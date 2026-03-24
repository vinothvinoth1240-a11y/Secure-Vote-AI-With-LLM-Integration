<?php
/**
 * Vote Controller – Submit, Results, Verify
 * Tamil Nadu CM Election 2026 | VoteSecure AI
 */

require_once 'config.php';
setCORSHeaders();

$body   = getJSONBody();
$action = $body['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ── SUBMIT VOTE ───────────────────────────────────────────────
    case 'submit':
        $voter_id     = sanitize($body['voter_id']      ?? '');
        $candidate_id = (int)($body['candidate_id']     ?? 0);
        $signature    = $body['digital_signature']      ?? '';
        $vote_hash    = sanitize($body['vote_hash']     ?? '');
        $election_type= sanitize($body['election_type'] ?? 'cm'); // 'cm' or 'pm'

        if (!$voter_id || !$candidate_id) jsonError('Voter ID and Candidate are required.');

        $pdo = getDBConnection();
        $pdo->beginTransaction();

        try {
            // Check voter exists and hasn't voted
            $stmt = $pdo->prepare('SELECT voter_id, name, has_voted, public_key FROM voters WHERE voter_id = ? FOR UPDATE');
            $stmt->execute([$voter_id]);
            $voter = $stmt->fetch();
            if (!$voter)             jsonError('Voter not found.');
            if ($voter['has_voted']) jsonError('You have already voted in this election.');

            // Check candidate exists (check both cm candidates and pm_candidates)
            $tbl = ($election_type === 'pm') ? 'pm_candidates' : 'candidates';
            $stmt = $pdo->prepare("SELECT candidate_id, name, party FROM $tbl WHERE candidate_id = ? AND is_active = 1");
            $stmt->execute([$candidate_id]);
            $candidate = $stmt->fetch();
            if (!$candidate) {
                // fallback to candidates table
                $stmt = $pdo->prepare('SELECT candidate_id, name, party FROM candidates WHERE candidate_id = ? AND is_active = 1');
                $stmt->execute([$candidate_id]);
                $candidate = $stmt->fetch();
            }
            if (!$candidate) jsonError('Invalid candidate selected.');

            // Generate vote hash if not provided
            if (!$vote_hash) {
                $vote_hash = hash('sha256', $voter_id . '|' . $candidate_id . '|' . $election_type . '|' . time());
            }

            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

            // Insert vote WITH voter_name and election_type
            $stmt = $pdo->prepare('
                INSERT INTO votes (voter_id, voter_name, election_type, candidate_id, digital_signature, vote_hash, ip_address, is_verified)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)
            ');
            $stmt->execute([$voter_id, $voter['name'], $election_type, $candidate_id, $signature, $vote_hash, $ip]);
            $vote_id = $pdo->lastInsertId();

            // Mark voter as having voted
            $pdo->prepare('UPDATE voters SET has_voted = 1 WHERE voter_id = ?')->execute([$voter_id]);

            // Audit log
            $pdo->prepare('INSERT INTO audit_log (event_type, voter_id, ip_address, details) VALUES (?,?,?,?)')->execute([
                'VOTE_CAST', $voter_id, $ip,
                "Vote cast by '{$voter['name']}' ({$election_type} election) for '{$candidate['name']}' ({$candidate['party']}). Vote ID: $vote_id"
            ]);

            $pdo->commit();

            jsonSuccess([
                'vote_id'        => $vote_id,
                'vote_hash'      => $vote_hash,
                'voter_name'     => $voter['name'],
                'election_type'  => $election_type,
                'candidate_name' => $candidate['name'],
                'party'          => $candidate['party'],
                'voted_at'       => date('Y-m-d H:i:s'),
            ], "Vote cast successfully! Thank you, {$voter['name']}. Your vote for {$candidate['name']} has been recorded.");

        } catch (Exception $e) {
            $pdo->rollBack();
            jsonError('Vote submission failed: ' . $e->getMessage());
        }
        break;


    // ── GET RESULTS ───────────────────────────────────────────────
    case 'results':
        $pdo   = getDBConnection();
        $votes = $pdo->query('SELECT * FROM v_vote_counts')->fetchAll();
        $sum   = $pdo->query('SELECT * FROM v_election_summary')->fetch();
        $cfg   = $pdo->query('SELECT config_key, config_value FROM election_config')->fetchAll(PDO::FETCH_KEY_PAIR);

        jsonSuccess([
            'candidates'       => $votes,
            'summary'          => $sum,
            'election_name'    => $cfg['election_name'] ?? 'TN CM Election 2026',
            'election_active'  => $cfg['election_active'] ?? '1',
            'total_votes'      => (int)($sum['total_votes_cast'] ?? 0),
            'total_registered' => (int)($sum['total_registered'] ?? 0),
            'turnout_percent'  => (float)($sum['turnout_percent'] ?? 0),
            'generated_at'     => date('Y-m-d H:i:s'),
        ]);
        break;


    // ── VERIFY VOTE ───────────────────────────────────────────────
    case 'verify':
        $vote_id   = (int)($body['vote_id']   ?? 0);
        $vote_hash = sanitize($body['vote_hash'] ?? '');

        if (!$vote_id && !$vote_hash) jsonError('Vote ID or Hash required.');

        $pdo  = getDBConnection();
        $stmt = $pdo->prepare('SELECT v.*, c.name AS candidate_name, c.party FROM votes v JOIN candidates c ON v.candidate_id=c.candidate_id WHERE v.vote_id=? OR v.vote_hash=?');
        $stmt->execute([$vote_id, $vote_hash]);
        $vote = $stmt->fetch();

        if (!$vote) jsonError('Vote not found. Hash or ID may be incorrect.', 404);

        jsonSuccess([
            'vote_id'        => $vote['vote_id'],
            'vote_hash'      => $vote['vote_hash'],
            'candidate_name' => $vote['candidate_name'],
            'party'          => $vote['party'],
            'voted_at'       => $vote['voted_at'],
            'is_verified'    => (bool)$vote['is_verified'],
            'signature_ok'   => !empty($vote['digital_signature']),
        ], 'Vote verified successfully.');
        break;


    // ── VOTE LOG (Admin) ──────────────────────────────────────────
    case 'log':
        $pdo  = getDBConnection();
        $stmt = $pdo->query('
            SELECT v.vote_id, v.voter_id, c.name AS candidate_name, c.party,
                   LEFT(v.digital_signature,20) AS signature_partial,
                   v.vote_hash, v.voted_at, v.ip_address
            FROM votes v
            JOIN candidates c ON v.candidate_id = c.candidate_id
            ORDER BY v.voted_at DESC LIMIT 100
        ');
        jsonSuccess(['votes' => $stmt->fetchAll(), 'count' => $stmt->rowCount()]);
        break;


    default:
        jsonError('Invalid action.', 400);
}

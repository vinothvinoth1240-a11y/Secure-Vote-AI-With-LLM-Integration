<?php
/**
 * Admin Controller – Dashboard, Candidates, Reports
 * Tamil Nadu CM Election 2026 | VoteSecure AI
 */

require_once 'config.php';
setCORSHeaders();

$body   = getJSONBody();
$action = $body['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ── DASHBOARD STATS ───────────────────────────────────────────
    case 'stats':
        $pdo  = getDBConnection();
        $sum  = $pdo->query('SELECT * FROM v_election_summary')->fetch();
        $cfg  = $pdo->query('SELECT config_key, config_value FROM election_config')->fetchAll(PDO::FETCH_KEY_PAIR);
        $top  = $pdo->query('SELECT * FROM v_vote_counts LIMIT 1')->fetch();
        jsonSuccess([
            'total_registered' => (int)($sum['total_registered'] ?? 0),
            'total_voted'      => (int)($sum['total_voted'] ?? 0),
            'total_votes_cast' => (int)($sum['total_votes_cast'] ?? 0),
            'turnout_percent'  => (float)($sum['turnout_percent'] ?? 0),
            'election_name'    => $cfg['election_name'] ?? 'TN CM Election 2026',
            'election_active'  => $cfg['election_active'] ?? '1',
            'leading_party'    => $top['party'] ?? 'N/A',
            'leading_candidate'=> $top['name'] ?? 'N/A',
            'leading_votes'    => (int)($top['vote_count'] ?? 0),
            'generated_at'     => date('Y-m-d H:i:s'),
        ]);
        break;

    // ── LIST CANDIDATES ───────────────────────────────────────────
    case 'candidates':
        $pdo  = getDBConnection();
        $stmt = $pdo->query('SELECT * FROM v_vote_counts');
        jsonSuccess(['candidates' => $stmt->fetchAll()]);
        break;

    // ── ADD CANDIDATE ─────────────────────────────────────────────
    case 'add_candidate':
        $name    = sanitize($body['name']    ?? '');
        $party   = sanitize($body['party']   ?? '');
        $symbol  = sanitize($body['party_symbol'] ?? '');
        $constit = sanitize($body['constituency'] ?? '');
        $manifesto = sanitize($body['manifesto'] ?? '');
        if (!$name || !$party) jsonError('Name and party are required.');
        $pdo  = getDBConnection();
        $stmt = $pdo->prepare('INSERT INTO candidates (name, party, party_symbol, constituency, manifesto) VALUES (?,?,?,?,?)');
        $stmt->execute([$name, $party, $symbol, $constit, $manifesto]);
        jsonSuccess(['candidate_id' => $pdo->lastInsertId()], 'Candidate added: ' . $name);
        break;

    // ── AUDIT LOG ─────────────────────────────────────────────────
    case 'audit':
        $pdo  = getDBConnection();
        $stmt = $pdo->query('SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 100');
        jsonSuccess(['logs' => $stmt->fetchAll()]);
        break;

    // ── EXPORT REPORT ─────────────────────────────────────────────
    case 'export':
        $pdo     = getDBConnection();
        $results = $pdo->query('SELECT * FROM v_vote_counts')->fetchAll();
        $sum     = $pdo->query('SELECT * FROM v_election_summary')->fetch();
        $cfg     = $pdo->query('SELECT config_key, config_value FROM election_config')->fetchAll(PDO::FETCH_KEY_PAIR);
        $lines   = [
            '=' . str_repeat('=', 59),
            'TAMIL NADU CM ELECTION 2026 – OFFICIAL RESULTS',
            ($cfg['election_name'] ?? 'TN Assembly Election 2026'),
            'Generated: ' . date('Y-m-d H:i:s'),
            '=' . str_repeat('=', 59),
            '',
            'ELECTION SUMMARY:',
            '  Total Registered Voters : ' . ($sum['total_registered'] ?? 0),
            '  Total Votes Cast        : ' . ($sum['total_votes_cast'] ?? 0),
            '  Voter Turnout           : ' . ($sum['turnout_percent'] ?? 0) . '%',
            '',
            'PARTY-WISE RESULTS:',
            str_repeat('-', 60),
        ];
        foreach ($results as $i => $r) {
            $lines[] = sprintf('  %2d. %-32s (%s) – %5d votes  (%s%%)',
                $i+1, $r['name'], $r['party'], $r['vote_count'], $r['percentage']);
        }
        $lines[] = str_repeat('=', 60);
        $lines[] = 'Cryptographic Integrity: All votes signed with RSA-2048 + SHA-256';
        $lines[] = 'Database: ai_voting_system | Table: votes';
        jsonSuccess(['report' => implode("\n", $lines)]);
        break;

    // ── RESET ELECTION (Danger!) ──────────────────────────────────
    case 'reset':
        if (($body['confirm'] ?? '') !== 'RESET_ELECTION_2026') {
            jsonError('Confirmation code required: RESET_ELECTION_2026');
        }
        $pdo = getDBConnection();
        $pdo->exec('DELETE FROM votes');
        $pdo->exec('UPDATE voters SET has_voted = 0');
        $pdo->prepare('INSERT INTO audit_log (event_type, details) VALUES (?,?)')->execute(
            ['ELECTION_RESET', 'All votes cleared by admin']
        );
        jsonSuccess([], 'Election data reset. All votes cleared.');
        break;

    default:
        jsonError('Invalid action.', 400);
}

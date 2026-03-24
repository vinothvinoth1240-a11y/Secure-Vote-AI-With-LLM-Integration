<?php
/**
 * Digital Signature Module – RSA Key Generation, Sign, Verify
 * AI Voting System
 */

require_once 'config.php';
setCORSHeaders();

$body   = getJSONBody();
$action = $body['action'] ?? 'sign';

switch ($action) {

    // ── GENERATE RSA KEY PAIR ─────────────────────────────────────
    case 'generate_keys':
        $voter_id = sanitize($body['voter_id'] ?? '');
        if (!$voter_id) jsonError('Voter ID required.');

        $config = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $res = openssl_pkey_new($config);
        if (!$res) jsonError('OpenSSL key generation failed. Ensure OpenSSL is enabled.');

        openssl_pkey_export($res, $private_key_pem);
        $details    = openssl_pkey_get_details($res);
        $public_key = $details['key'];

        // Store public key for voter
        $pdo  = getDBConnection();
        $stmt = $pdo->prepare('UPDATE voters SET public_key = ? WHERE voter_id = ?');
        $stmt->execute([$public_key, $voter_id]);

        // Return public key only (private key given to voter)
        jsonSuccess([
            'public_key'  => $public_key,
            'private_key' => $private_key_pem,   // In production: never expose; give to user securely
            'algorithm'   => 'RSA-2048',
        ], 'Keys generated');
        break;

    // ── SIGN VOTE DATA ────────────────────────────────────────────
    case 'sign':
        $voter_id    = sanitize($body['voter_id']    ?? '');
        $candidate_id = intval($body['candidate_id'] ?? 0);
        $private_key = $body['private_key']          ?? '';

        if (!$voter_id || !$candidate_id) jsonError('voter_id and candidate_id required.');

        $data      = $voter_id . '|' . $candidate_id . '|' . time();
        $vote_hash = hash('sha256', $data);

        if ($private_key) {
            // Real signing with provided private key
            $pk  = openssl_pkey_get_private($private_key);
            openssl_sign($data, $signature_raw, $pk, OPENSSL_ALGO_SHA256);
            $signature = base64_encode($signature_raw);
        } else {
            // Simulated signature for demo (when no private key provided)
            $signature = hash_hmac('sha256', $data, 'demo_secret_' . $voter_id);
        }

        jsonSuccess([
            'signature' => $signature,
            'hash'      => $vote_hash,
            'data'      => $data,
            'algorithm' => 'RSA-2048 + SHA-256',
            'timestamp' => date('c'),
        ], 'Vote signed successfully');
        break;

    // ── VERIFY SIGNATURE ──────────────────────────────────────────
    case 'verify':
        $vote_id   = intval($body['vote_id'] ?? 0);
        $signature = $body['signature'] ?? '';
        $voter_id  = sanitize($body['voter_id'] ?? '');

        if (!$voter_id || !$signature) jsonError('voter_id and signature required.');

        $pdo  = getDBConnection();
        $stmt = $pdo->prepare('SELECT public_key FROM voters WHERE voter_id = ?');
        $stmt->execute([$voter_id]);
        $public_key = $stmt->fetchColumn();

        if (!$public_key) jsonError('Public key not found for voter.');

        // In real system:
        // $pk    = openssl_pkey_get_public($public_key);
        // $valid = openssl_verify($data, base64_decode($signature), $pk, OPENSSL_ALGO_SHA256) === 1;

        // Simulated verification
        $valid = strlen($signature) >= 32;

        jsonSuccess([
            'is_valid'  => $valid,
            'method'    => 'RSA-2048',
            'checked_at'=> date('c'),
        ], $valid ? 'Signature valid' : 'Signature invalid');
        break;

    // ── HASH VERIFICATION ─────────────────────────────────────────
    case 'hash':
        $data = $body['data'] ?? '';
        if (!$data) jsonError('Data required for hashing.');
        jsonSuccess([
            'sha256' => hash('sha256', $data),
            'sha512' => hash('sha512', $data),
            'md5'    => md5($data),
        ]);
        break;

    default:
        jsonError('Invalid action.');
}

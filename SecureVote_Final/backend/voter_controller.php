<?php
/**
 * Voter Controller – Registration, Login, Profile
 * Tamil Nadu CM Election 2026 | VoteSecure AI
 * Saves ALL voter input fields to database
 */

require_once 'config.php';
setCORSHeaders();

$body   = getJSONBody();
$action = $body['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ── REGISTER – Saves ALL voter input to database ─────────────
    case 'register':
        $name             = sanitize($body['name']             ?? '');
        $voter_id         = sanitize($body['voter_id']         ?? '');
        $aadhaar_no       = sanitize($body['aadhaar_no']       ?? '');
        $dob              = sanitize($body['dob']              ?? '');
        $mobile           = sanitize($body['mobile']           ?? '');
        $address          = sanitize($body['address']          ?? '');
        $district         = sanitize($body['district']         ?? '');
        $constituency     = sanitize($body['constituency']     ?? '');
        $password         = $body['password']                  ?? '';
        $face_data        = $body['face_data']                 ?? '';   // base64 webcam captures
        $fingerprint_data = $body['fingerprint_data']          ?? '';   // fingerprint template data

        // ── Validation ─────────────────────────────────────────
        if (!$name || !$voter_id || !$aadhaar_no || !$mobile || !$constituency || !$password) {
            jsonError('All required fields (Name, Voter ID, Aadhaar, Mobile, Constituency, Password) must be filled.');
        }
        if (strlen($password) < 6) {
            jsonError('Password must be at least 6 characters long.');
        }
        if (!preg_match('/^\d{12}$/', $aadhaar_no)) {
            jsonError('Aadhaar number must be exactly 12 digits.');
        }
        if (!preg_match('/^\d{10}$/', $mobile)) {
            jsonError('Mobile number must be exactly 10 digits.');
        }

        $pdo = getDBConnection();

        // Check duplicates
        $stmt = $pdo->prepare('SELECT voter_id, aadhaar_no FROM voters WHERE voter_id = ? OR aadhaar_no = ?');
        $stmt->execute([$voter_id, $aadhaar_no]);
        $existing = $stmt->fetch();
        if ($existing) {
            if ($existing['voter_id'] === $voter_id) {
                jsonError('❌ Voter ID "' . $voter_id . '" is already registered. Each voter must use a unique Voter ID. Please login instead.');
            } else {
                jsonError('❌ Your Aadhaar number is already registered. You cannot register twice. Please login with your existing Voter ID.');
            }
        }

        // Generate RSA key pair
        $rsa_config = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $key_res    = openssl_pkey_new($rsa_config);
        $public_key = '';
        if ($key_res) {
            $key_details = openssl_pkey_get_details($key_res);
            $public_key  = $key_details['key'] ?? ('RSA_PUB_' . bin2hex(random_bytes(16)));
        } else {
            $public_key  = 'RSA_PUB_' . bin2hex(random_bytes(32));
        }

        $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

        // ── INSERT ALL FIELDS TO DATABASE ─────────────────────
        $stmt = $pdo->prepare('
            INSERT INTO voters
                (voter_id, name, dob, aadhaar_no, mobile, address, district,
                 constituency, password_hash, face_data, fingerprint_data,
                 public_key, face_enrolled, fp_enrolled, registered_at)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ');
        $stmt->execute([
            $voter_id,
            $name,
            $dob ?: null,
            $aadhaar_no,
            $mobile,
            $address ?: '',
            $district ?: '',
            $constituency,
            $password_hash,
            $face_data ?: null,
            $fingerprint_data ?: null,
            $public_key,
            !empty($face_data) ? 1 : 0,
            !empty($fingerprint_data) ? 1 : 0,
        ]);

        $new_id = $pdo->lastInsertId();

        // Log to audit table
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare('INSERT INTO audit_log (event_type, voter_id, ip_address, details) VALUES (?,?,?,?)');
        $stmt->execute([
            'VOTER_REGISTER',
            $voter_id,
            $ip,
            "Voter '$name' registered. Constituency: $constituency. Face: " . (!empty($face_data) ? 'YES' : 'NO') . ". FP: " . (!empty($fingerprint_data) ? 'YES' : 'NO')
        ]);

        jsonSuccess([
            'voter_id'    => $voter_id,
            'name'        => $name,
            'constituency'=> $constituency,
            'public_key'  => substr($public_key, 0, 40) . '...',
            'db_id'       => $new_id,
        ], "Registration successful! Welcome, $name.");
        break;


    // ── UPDATE BIOMETRICS – Save face/fingerprint data ───────────
    case 'update_biometrics':
        $voter_id         = sanitize($body['voter_id']         ?? '');
        $face_data        = $body['face_data']                 ?? '';
        $fingerprint_data = $body['fingerprint_data']          ?? '';

        if (!$voter_id) jsonError('Voter ID is required.');

        $pdo  = getDBConnection();
        $stmt = $pdo->prepare('SELECT id FROM voters WHERE voter_id = ?');
        $stmt->execute([$voter_id]);
        if (!$stmt->fetch()) jsonError('Voter not found.', 404);

        $stmt = $pdo->prepare('
            UPDATE voters
            SET face_data         = COALESCE(?, face_data),
                fingerprint_data  = COALESCE(?, fingerprint_data),
                face_enrolled     = CASE WHEN ? != "" THEN 1 ELSE face_enrolled END,
                fp_enrolled       = CASE WHEN ? != "" THEN 1 ELSE fp_enrolled   END
            WHERE voter_id = ?
        ');
        $stmt->execute([$face_data ?: null, $fingerprint_data ?: null, $face_data, $fingerprint_data, $voter_id]);

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare('INSERT INTO audit_log (event_type, voter_id, ip_address, details) VALUES (?,?,?,?)');
        $stmt->execute(['BIOMETRIC_UPDATE', $voter_id, $ip, 'Biometric data updated']);

        jsonSuccess([], 'Biometric data saved to database successfully.');
        break;


    // ── LOGIN ─────────────────────────────────────────────────────
    case 'login':
        $voter_id = sanitize($body['voter_id'] ?? '');
        $password = $body['password']          ?? '';
        $role     = sanitize($body['role']     ?? 'voter');

        if (!$voter_id || !$password) jsonError('Voter ID and password are required.');

        $pdo = getDBConnection();

        if ($role === 'admin') {
            $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
            $stmt->execute([$voter_id]);
            $admin = $stmt->fetch();
            if (!$admin || !password_verify($password, $admin['password_hash'])) {
                jsonError('Invalid admin credentials.');
            }
            // Update last login
            $pdo->prepare('UPDATE admins SET last_login=NOW() WHERE id=?')->execute([$admin['id']]);

            session_start();
            $_SESSION['voter_id'] = $admin['id'];
            $_SESSION['role']     = 'admin';
            jsonSuccess(['name' => $admin['name'], 'role' => 'admin', 'username' => $admin['username']], 'Admin login successful.');

        } else {
            $stmt = $pdo->prepare('SELECT * FROM voters WHERE voter_id = ?');
            $stmt->execute([$voter_id]);
            $voter = $stmt->fetch();

            if (!$voter || !password_verify($password, $voter['password_hash'])) {
                jsonError('Invalid Voter ID or password. Please try again.');
            }
            if (!$voter['is_active']) {
                jsonError('Your voter account has been deactivated. Contact election office.');
            }
            if ($voter['has_voted']) {
                jsonError('You have already cast your vote in this election. Thank you for voting!');
            }

            session_start();
            $_SESSION['voter_id']     = $voter_id;
            $_SESSION['role']         = 'voter';
            $_SESSION['voter_name']   = $voter['name'];
            $_SESSION['constituency'] = $voter['constituency'];

            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $pdo->prepare('INSERT INTO audit_log (event_type, voter_id, ip_address, details) VALUES (?,?,?,?)')->execute(
                ['VOTER_LOGIN', $voter_id, $ip, "Voter '{$voter['name']}' logged in"]
            );

            jsonSuccess([
                'name'         => $voter['name'],
                'role'         => 'voter',
                'voter_id'     => $voter_id,
                'constituency' => $voter['constituency'],
                'district'     => $voter['district'] ?? '',
                'has_voted'    => (bool)$voter['has_voted'],
            ], 'Login successful. Welcome, ' . $voter['name'] . '!');
        }
        break;


    // ── GET VOTER PROFILE ─────────────────────────────────────────
    case 'profile':
        $voter_id = sanitize($body['voter_id'] ?? $_GET['voter_id'] ?? '');
        if (!$voter_id) jsonError('Voter ID required.');
        $pdo  = getDBConnection();
        $stmt = $pdo->prepare('SELECT voter_id, name, dob, constituency, district, mobile, address, registered_at, has_voted, face_enrolled, fp_enrolled FROM voters WHERE voter_id = ?');
        $stmt->execute([$voter_id]);
        $voter = $stmt->fetch();
        if (!$voter) jsonError('Voter not found.', 404);
        jsonSuccess($voter);
        break;


    // ── LIST ALL VOTERS (Admin only) ──────────────────────────────
    case 'list':
        $pdo  = getDBConnection();
        $stmt = $pdo->query('SELECT voter_id, name, dob, constituency, district, mobile, has_voted, face_enrolled, fp_enrolled, registered_at FROM voters ORDER BY registered_at DESC');
        $voters = $stmt->fetchAll();
        jsonSuccess(['voters' => $voters, 'total' => count($voters)]);
        break;


    // ── LOGOUT ────────────────────────────────────────────────────
    case 'logout':
        session_start();
        $voter_id = $_SESSION['voter_id'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        if ($voter_id) {
            $pdo = getDBConnection();
            $pdo->prepare('INSERT INTO audit_log (event_type, voter_id, ip_address, details) VALUES (?,?,?,?)')->execute(
                ['VOTER_LOGOUT', $voter_id, $ip, 'Voter logged out']
            );
        }
        session_destroy();
        jsonSuccess([], 'Logged out successfully.');
        break;

    default:
        jsonError('Invalid action.', 400);
}

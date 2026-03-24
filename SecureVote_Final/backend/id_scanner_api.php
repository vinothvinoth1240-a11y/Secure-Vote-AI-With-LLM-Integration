<?php
/**
 * ============================================================
 *  id_scanner_api.php — PHP Bridge: Browser → Python OCR
 *  SecureVote AI | LLM Module 3
 * ============================================================
 *
 *  VIVA: "The browser sends a base64 camera image to this PHP.
 *  PHP securely calls Python aadhaar_scanner.py using exec().
 *  Python does the heavy OCR work and returns JSON.
 *  PHP validates + sanitizes and sends fields to the browser.
 *  This separation keeps Python and PHP in their strengths."
 *
 *  Security: escapeshellarg() prevents command injection.
 *  API KEY: aadhaar_scanner.py reads GEMINI_API_KEY from
 *           this same config approach (see Python file).
 * ============================================================
 */

require_once 'config.php';
setCORSHeaders();

$req = getJSONBody();
$b64 = $req['image_b64'] ?? '';

if (!$b64) jsonError('image_b64 is required.');
if (strlen($b64) > 8_000_000) jsonError('Image too large. Use a smaller photo.');

// Strip data URL prefix if present
$b64 = preg_replace('/^data:image\/\w+;base64,/', '', $b64);

// Locate Python script
$script = realpath(__DIR__ . '/../ai_module/aadhaar_scanner.py');
if (!$script || !file_exists($script)) {
    jsonError('aadhaar_scanner.py not found in ai_module/ folder.');
}

// Pass API key as environment variable to Python
$apiKey = AIzaSyDgJuZ2wQ7oAcv5Do2BKDpv8S10D5TIN34;
$python = (PHP_OS_FAMILY === 'Windows') ? 'python' : 'python3';

// Build command — escapeshellarg() prevents injection attacks
// VIVA: "escapeshellarg wraps the argument in single quotes
//        so a malicious user cannot inject shell commands."
$cmd = "GEMINI_API_KEY=" . escapeshellarg($apiKey)
     . " " . escapeshellcmd($python)
     . " " . escapeshellarg($script)
     . " --image_b64 " . escapeshellarg($b64)
     . " 2>&1";

set_time_limit(60);
exec($cmd, $outputLines, $exitCode);
$raw = implode("\n", $outputLines);

// Parse JSON from Python output
$jsonStart = strrpos($raw, '{');
$jsonEnd   = strrpos($raw, '}');

if ($jsonStart !== false && $jsonEnd !== false) {
    $parsed = json_decode(substr($raw, $jsonStart, $jsonEnd - $jsonStart + 1), true);
    if ($parsed) {
        // Sanitize every field before sending to browser
        echo json_encode([
            'success'        => (bool)($parsed['success'] ?? false),
            'name'           => sanitize($parsed['name']           ?? ''),
            'dob'            => preg_match('/^\d{4}-\d{2}-\d{2}$/', $parsed['dob'] ?? '') ? $parsed['dob'] : '',
            'aadhaar_number' => preg_replace('/\D/', '', $parsed['aadhaar_number'] ?? ''),
            'voter_id'       => sanitize($parsed['voter_id']       ?? ''),
            'address'        => sanitize($parsed['address']        ?? ''),
            'gender'         => in_array($parsed['gender']??'', ['Male','Female','Other']) ? $parsed['gender'] : '',
            'confidence'     => (int)($parsed['confidence']        ?? 0),
            'error'          => sanitize($parsed['error']          ?? ''),
        ]);
        exit;
    }
}

// If Python failed, give helpful error
echo json_encode([
    'success' => false,
    'message' => 'OCR scanner failed.',
    'details' => substr($raw, 0, 400),
    'fix'     => 'Run: pip install opencv-python easyocr requests Pillow',
]);

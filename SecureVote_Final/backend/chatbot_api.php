<?php
/**
 * ============================================================
 *  chatbot_api.php — AI Voting Assistant Chatbot
 *  SecureVote AI | LLM Module 1
 * ============================================================
 *
 *  VIVA: "The browser cannot call Gemini directly for security
 *  reasons (API key exposure + CORS). So the frontend calls
 *  THIS PHP file, which safely calls Gemini server-side
 *  and sends the answer back as JSON."
 *
 *  API KEY: Set GEMINI_API_KEY in backend/config.php
 * ============================================================
 */

require_once 'config.php';
setCORSHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('POST method required.');
}

// ── Parse incoming request ─────────────────────────────────
$req     = getJSONBody();
$message = trim(strip_tags($req['message'] ?? ''));
$history = array_slice($req['history'] ?? [], -6);   // last 6 turns
$context = $req['context'] ?? 'general';              // 'general' | 'auth_error'

if (!$message) jsonError('Message is required.');

// ── Voting-specific system prompt ─────────────────────────
$systemPrompt = <<<PROMPT
You are VoteSecure AI Assistant for the Tamil Nadu CM Election 2026.

Help voters with:
1. REGISTRATION: 4 steps — Personal Details → Face Capture (5 photos) → Fingerprint → Complete.
   Use the Aadhaar Scanner button to auto-fill the form by scanning your ID card.
2. LOGIN & VOTING: Login → Face Recognition (OpenCV LBPH) → Fingerprint (minutiae matching)
   → Digital Signature (RSA-2048) → Select Candidate → Cast Vote → Get SHA-256 Hash Receipt.
3. AUTHENTICATION ISSUES:
   - Face fails? Check lighting, remove glasses, face camera directly, ensure 5 face photos were registered.
   - Fingerprint fails? Clean dry finger, press firmly, retry.
   - Login fails? Check Voter ID spelling and password (min 6 chars).
4. SECURITY: Vote is hashed SHA-256, signed RSA-2048, stored in MySQL. One-vote-per-person enforced.
5. AADHAAR SCANNER: Click the blue camera button on registration. Show your Aadhaar/Voter ID to camera.
   OpenCV + EasyOCR + Gemini AI extracts fields and fills the form automatically.
6. CANDIDATES TN CM 2026: DMK (M.K. Stalin), TVK (Thalapathi Vijay), NTK (Seeman),
   ADMK (Edappadi K. Palaniswami), BJP (Annamalai K.), INC (Selvaperunthagai),
   VCK (Thirumavalavan), PMK (Dr. Anbumani Ramadoss), DMDK (Premalatha Vijayakanth), NOTA.
7. ADMIN: Login as admin to view live results, vote logs, AI analysis, export reports.

Rules:
- Be concise, friendly, use simple English.
- Answers under 150 words unless detailed steps are needed.
- Do NOT discuss unrelated topics. If asked, say "I can only help with voting topics."
PROMPT;

// Add auth-error context if applicable
if ($context === 'auth_error') {
    $message = "Authentication failed: $message. Give step-by-step troubleshooting tips.";
}

// ── Call Gemini API ────────────────────────────────────────
// Build multi-turn conversation history
$contents = [];
foreach ($history as $h) {
    $role = ($h['role'] ?? '') === 'assistant' ? 'model' : 'user';
    if (!empty($h['content'])) {
        $contents[] = ['role' => $role, 'parts' => [['text' => $h['content']]]];
    }
}
$contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

// Demo mode check (no API key)
if (GEMINI_API_KEY === 'YOUR_GEMINI_API_KEY_HERE') {
    $reply = getDemoReply($message);
    logChatMessage($message, $reply, true);
    echo json_encode(['success'=>true,'reply'=>$reply,'demo'=>true]);
    exit;
}

// Real Gemini call with conversation history
$url = 'https://generativelanguage.googleapis.com/v1beta/models/'
     . GEMINI_MODEL . ':generateContent?key=' . GEMINI_API_KEY;

$payload = [
    'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
    'contents'           => $contents,
    'generationConfig'   => ['maxOutputTokens' => 400, 'temperature' => 0.7],
];

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 25,
]);
$res = curl_exec($ch); $err = curl_error($ch); curl_close($ch);

if ($err) {
    jsonError("Network error: $err. Check internet connection.");
}

$data = json_decode($res, true);
$text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

if ($text) {
    $reply = formatMarkdownToHTML($text);
    logChatMessage($message, $reply, false);
    echo json_encode(['success' => true, 'reply' => $reply]);
} else {
    $errMsg = $data['error']['message'] ?? 'No response from Gemini.';
    echo json_encode(['success' => false, 'message' => $errMsg]);
}

// ── Log chat to database (optional) ──────────────────────
function logChatMessage(string $q, string $a, bool $demo): void {
    try {
        $pdo  = getDBConnection();
        $ip   = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare('INSERT INTO chatbot_logs (user_message, bot_response, is_demo, ip_address) VALUES (?,?,?,?)');
        $stmt->execute([substr($q,0,500), substr($a,0,1000), $demo?1:0, $ip]);
    } catch (Exception $e) { /* silent — table may not exist yet */ }
}

// ── Demo replies when no API key ──────────────────────────
function getDemoReply(string $q): string {
    $q = strtolower($q);
    if (str_contains($q,'register')) return '<strong>📋 Registration Steps:</strong><ul><li>Click REGISTER in the top menu</li><li>Use the 🪪 <strong>Aadhaar Scanner</strong> to auto-fill your details</li><li>Enter Name, DOB, Aadhaar (12 digits), Voter ID, Mobile, District, Constituency</li><li>Capture your face 5 times with webcam</li><li>Tap the fingerprint sensor</li><li>Click Complete — all data saved to MySQL database</li></ul>';
    if (str_contains($q,'vote'))     return '<strong>🗳️ How to Vote:</strong><ul><li>Login with Voter ID + Password</li><li>Complete Face Recognition ✅</li><li>Complete Fingerprint Scan ✅</li><li>Digital Signature auto-generated (RSA-2048)</li><li>Select your candidate from the 10-party grid</li><li>Confirm → Vote saved to database with SHA-256 hash receipt</li></ul>';
    if (str_contains($q,'face'))     return '<strong>👁️ Face Recognition:</strong><br>Uses <strong>OpenCV LBPH algorithm</strong>.<br><br>During registration, 5 face photos are stored. At login, your live face is compared — 85%+ confidence required.<br><br>💡 <strong>Tips:</strong> Good lighting · Face camera directly · Remove glasses · Plain background.';
    if (str_contains($q,'finger'))   return '<strong>🖐️ Fingerprint Authentication:</strong><br>Uses <strong>minutiae-based matching</strong> (ridge endings + bifurcations).<br>FAR: &lt;0.001% | Speed: &lt;1 second<br><br>💡 <strong>Tips:</strong> Clean dry finger · Press firmly on sensor center · Don\'t tilt finger.';
    if (str_contains($q,'secure') || str_contains($q,'safe')) return '<strong>🔒 Security Features:</strong><ul><li>Triple auth: Face + Fingerprint + Digital Signature</li><li>RSA-2048 vote signing</li><li>SHA-256 vote hashing</li><li>Double-vote prevention (MySQL UNIQUE constraint)</li><li>BCrypt password hashing (cost=10)</li><li>PDO prepared statements (SQL injection prevention)</li><li>Full audit log with IP + timestamp</li></ul>';
    if (str_contains($q,'aadhaar') || str_contains($q,'scan')) return '<strong>🪪 Aadhaar/ID Scanner:</strong><br>On the registration page, click the <strong>blue camera button</strong> at the top.<br><br>Hold your Aadhaar card or Voter ID card steady in the camera frame.<br>Click Capture → Python OCR reads the text → Gemini AI extracts Name, DOB, Aadhaar No, Address → Form is auto-filled!';
    if (str_contains($q,'candidate') || str_contains($q,'party')) return '<strong>🏛️ TN CM 2026 Candidates:</strong><ul><li>🌅 M.K. Stalin — DMK</li><li>✊ Thalapathi Vijay — TVK</li><li>🌾 Seeman — NTK</li><li>🌿 Edappadi K. Palaniswami — ADMK</li><li>🪷 Annamalai K. — BJP</li><li>✋ K. Selvaperunthagai — INC</li><li>🔴 Thol. Thirumavalavan — VCK</li><li>🌻 Dr. Anbumani Ramadoss — PMK</li><li>⚡ Premalatha Vijayakanth — DMDK</li><li>🚫 NOTA</li></ul>';
    if (str_contains($q,'admin'))    return '<strong>👤 Admin Access:</strong><br>On the login page, select <strong>"Admin"</strong> from the dropdown.<br>Username: <code>admin</code> | Password: <code>admin123</code><br><br>Admin can view live results, vote logs, AI analysis, export reports, and manage candidates.';
    if (str_contains($q,'fail') || str_contains($q,'error') || str_contains($q,'problem')) return '<strong>⚠️ Authentication Troubleshooting:</strong><ul><li><strong>Face fails?</strong> Better lighting · Face camera directly · Remove glasses · Re-register with 5 photos</li><li><strong>Fingerprint fails?</strong> Wipe finger dry · Press firmly · Try a different finger</li><li><strong>Login fails?</strong> Check Voter ID exact spelling · Password min 6 chars · Try demo: TN2026001 / password123</li></ul>';
    return '<strong>🤖 VoteSecure AI Assistant</strong><br><br>I\'m in <em>demo mode</em>. Add your Gemini API key in <code>backend/config.php</code> for full AI responses.<br><br>Try asking:<br>• How to register<br>• How to vote<br>• Face recognition tips<br>• Security features<br>• Aadhaar scanner<br>• Who are the candidates';
}

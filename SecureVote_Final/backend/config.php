<?php
/**
 * ============================================================
 *  config.php — Master Configuration
 *  SecureVote AI | BCA Final Year Project
 *  Tamil Nadu CM Election 2026
 * ============================================================
 *
 *  VIVA: "This is the single configuration file for the
 *  entire system. All database credentials, API keys, and
 *  security settings are defined here. Best practice:
 *  centralized configuration management."
 *
 *  ⚠️  PASTE YOUR GEMINI API KEY BELOW (Line 28)
 *  Get FREE key → https://aistudio.google.com/app/apikey
 * ============================================================
 */

// ┌─────────────────────────────────────────────────────────┐
// │  🔑  GEMINI AI API KEY  — PASTE YOUR KEY HERE           │
// └─────────────────────────────────────────────────────────┘
define('GEMINI_API_KEY', 'AIzaSyDgJuZ2wQ7oAcv5Do2BKDpv8S10D5TIN34');
define('GEMINI_MODEL',   'gemini-1.5-flash');

// ── 🗄️  Database ──────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_NAME',    'ai_voting_system');
define('DB_PORT',    3306);
define('DB_CHARSET', 'utf8mb4');

// ── 🔒 Security ───────────────────────────────────────────────
define('BCRYPT_COST',        10);
define('SESSION_TIMEOUT',    3600);
define('MAX_LOGIN_ATTEMPTS', 5);

// ── 🗳️  Election ──────────────────────────────────────────────
define('ELECTION_NAME', 'Tamil Nadu CM Election 2026');
define('ALLOWED_ORIGIN', '*');

// =============================================================
//  HELPER FUNCTIONS
// =============================================================

/**
 * PDO Database Connection (Singleton)
 * VIVA: "Singleton pattern reuses one DB connection
 *        instead of opening a new one per query."
 */
function getDBConnection(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',
                   DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        die(json_encode(['success'=>false,'message'=>'Database connection failed. Start XAMPP MySQL.']));
    }
}

/** Standard CORS + JSON response headers */
function setCORSHeaders(): void {
    header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
}

/** Send success JSON response and exit */
function jsonSuccess(array $data = [], string $message = 'OK'): void {
    echo json_encode(['success'=>true,'message'=>$message,'data'=>$data]);
    exit;
}

/** Send error JSON response and exit */
function jsonError(string $message, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['success'=>false,'message'=>$message]);
    exit;
}

/** Sanitize user input — removes tags + encodes HTML */
function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/** Parse JSON body from request */
function getJSONBody(): array {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

/**
 * Call Gemini LLM API — used by chatbot, result analysis, scanner
 * VIVA: "Reusable function: give it a system prompt and user
 *        message, it returns the AI's text response."
 *
 * @param string $systemPrompt  AI role/instructions
 * @param string $userMessage   User question or data
 * @param int    $maxTokens     Max response length
 * @return string               AI response text or '__DEMO__'
 */
function callGemini(string $systemPrompt, string $userMessage, int $maxTokens = 400): string {
    if (GEMINI_API_KEY === 'YOUR_GEMINI_API_KEY_HERE') {
        return '__DEMO__';  // caller handles demo mode
    }
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
         . GEMINI_MODEL . ':generateContent?key=' . GEMINI_API_KEY;

    $payload = [
        'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
        'contents'           => [['role'=>'user','parts'=>[['text'=>$userMessage]]]],
        'generationConfig'   => ['maxOutputTokens'=>$maxTokens,'temperature'=>0.7],
    ];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 20,
    ]);
    $res = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
    if ($err) return 'Connection error: ' . $err;
    $d = json_decode($res, true);
    return $d['candidates'][0]['content']['parts'][0]['text']
           ?? ($d['error']['message'] ?? 'No response from AI.');
}

/** Convert Gemini markdown to safe HTML */
function formatMarkdownToHTML(string $t): string {
    $t = htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
    $t = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $t);
    $t = preg_replace('/\*(.+?)\*/s',     '<em>$1</em>',         $t);
    $t = preg_replace('/^[-*] (.+)$/m',   '<li>$1</li>',         $t);
    $t = preg_replace('/(<li>.+<\/li>\n?)+/s', '<ul>$0</ul>',    $t);
    return nl2br($t);
}

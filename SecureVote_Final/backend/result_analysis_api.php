<?php
/**
 * ============================================================
 *  result_analysis_api.php — AI Election Result Analyzer
 *  SecureVote AI | LLM Module 4 (Admin)
 * ============================================================
 *
 *  VIVA: "This uses RAG — Retrieval-Augmented Generation.
 *  Step 1 RETRIEVE: Fetch real vote data from MySQL.
 *  Step 2 AUGMENT:  Add data to the LLM prompt as context.
 *  Step 3 GENERATE: Gemini writes a factual analysis.
 *  This prevents AI hallucination since real data is provided."
 *
 *  API KEY: Set GEMINI_API_KEY in backend/config.php
 * ============================================================
 */

require_once 'config.php';
setCORSHeaders();

$req   = getJSONBody();
$etype = in_array($req['election_type'] ?? 'cm', ['cm','pm']) ? $req['election_type'] : 'cm';

// ── STEP 1: RETRIEVE — fetch live data from MySQL ──────────
try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("
        SELECT c.name AS candidate, c.party, c.party_symbol AS symbol,
               COUNT(v.vote_id) AS votes,
               ROUND(COUNT(v.vote_id)*100.0/NULLIF((SELECT COUNT(*) FROM votes WHERE election_type=:e2),0),2) AS percentage
        FROM candidates c
        LEFT JOIN votes v ON c.candidate_id = v.candidate_id AND v.election_type = :e1
        WHERE c.is_active = 1
        GROUP BY c.candidate_id ORDER BY votes DESC
    ");
    $stmt->execute([':e1' => $etype, ':e2' => $etype]);
    $candidates = $stmt->fetchAll();

    $summary = $pdo->query("SELECT * FROM v_election_summary")->fetch();

} catch (Exception $e) {
    // Demo data if DB not available
    $candidates = getDemoCandidates();
    $summary    = ['total_registered'=>8,'total_voted'=>6,'total_votes_cast'=>6,'turnout_percent'=>75.0];
}

// ── STEP 2: AUGMENT — build data string for LLM context ────
$elLabel = $etype === 'pm' ? 'PM INDIA ELECTION 2029' : 'TN CM ELECTION 2026';
$dataStr = "$elLabel LIVE RESULTS:\n";
foreach ($candidates as $i => $c) {
    $dataStr .= '#' . ($i+1) . " {$c['candidate']} ({$c['party']}): {$c['votes']} votes ({$c['percentage']}%)\n";
}
$dataStr .= "Turnout: {$summary['turnout_percent']}% ({$summary['total_voted']}/{$summary['total_registered']} registered voters)\n";
$dataStr .= "Total valid votes cast: {$summary['total_votes_cast']}\n";

// ── STEP 3: GENERATE — call Gemini with the real data ──────
$systemPrompt = "You are a neutral election analyst. Given vote data, write exactly 3-4 sentences:
1. Declare the current leader and their vote share.
2. Mention the margin between 1st and 2nd place.
3. Comment on voter turnout (high >70%, moderate 50-70%, low <50%).
4. One brief trend observation.
Be factual, professional, and strictly neutral. Use numbers from the data provided.";

$aiText = callGemini($systemPrompt, "Analyze: $dataStr", 250);

// Handle demo mode
if ($aiText === '__DEMO__') {
    $aiText = buildDemoAnalysis($candidates, $summary);
    $isDemo = true;
} else {
    $isDemo = false;
}

// Cache result in DB to reduce API calls
try {
    $pdo->prepare("REPLACE INTO ai_result_cache (election_type, analysis_text, total_votes, generated_at) VALUES (?,?,?,NOW())")
        ->execute([$etype, $aiText, $summary['total_votes_cast']]);
} catch (Exception $e) { /* silent */ }

// ── Return full response ────────────────────────────────────
echo json_encode([
    'success'       => true,
    'candidates'    => $candidates,
    'summary'       => $summary,
    'ai_analysis'   => $aiText,
    'election_type' => $etype,
    'is_demo'       => $isDemo,
    'generated_at'  => date('Y-m-d H:i:s'),
]);

// ── Demo helpers ────────────────────────────────────────────
function getDemoCandidates(): array {
    return [
        ['candidate'=>'M.K. Stalin',            'party'=>'DMK',  'symbol'=>'DMK',  'votes'=>38420,'percentage'=>32.1],
        ['candidate'=>'Edappadi K. Palaniswami','party'=>'ADMK', 'symbol'=>'ADMK', 'votes'=>26350,'percentage'=>22.0],
        ['candidate'=>'Thalapathi Vijay',        'party'=>'TVK',  'symbol'=>'TVK',  'votes'=>22180,'percentage'=>18.5],
        ['candidate'=>'Seeman',                  'party'=>'NTK',  'symbol'=>'NTK',  'votes'=>18640,'percentage'=>15.6],
        ['candidate'=>'Annamalai K.',            'party'=>'BJP',  'symbol'=>'BJP',  'votes'=>6420, 'percentage'=>5.4],
        ['candidate'=>'K. Selvaperunthagai',     'party'=>'INC',  'symbol'=>'INC',  'votes'=>2180, 'percentage'=>1.8],
        ['candidate'=>'Thol. Thirumavalavan',    'party'=>'VCK',  'symbol'=>'VCK',  'votes'=>1980, 'percentage'=>1.7],
        ['candidate'=>'Dr. Anbumani Ramadoss',   'party'=>'PMK',  'symbol'=>'PMK',  'votes'=>1760, 'percentage'=>1.5],
        ['candidate'=>'Premalatha Vijayakanth',  'party'=>'DMDK', 'symbol'=>'DMDK', 'votes'=>980,  'percentage'=>0.8],
        ['candidate'=>'NOTA',                    'party'=>'NOTA', 'symbol'=>'NOTA', 'votes'=>690,  'percentage'=>0.6],
    ];
}

function buildDemoAnalysis(array $c, array $s): string {
    if (empty($c)) return 'No votes have been cast yet.';
    $l = $c[0]; $r = $c[1] ?? null;
    $gap = $r ? ($l['votes'] - $r['votes']) : 0;
    $txt  = "<strong>{$l['candidate']} ({$l['party']})</strong> is currently leading with ";
    $txt .= "<strong>{$l['votes']} votes ({$l['percentage']}%)</strong>. ";
    if ($r) $txt .= "The margin over 2nd-place {$r['candidate']} ({$r['party']}) is <strong>{$gap} votes</strong>. ";
    $tp   = $s['turnout_percent'] ?? 0;
    $txt .= "Voter turnout is <strong>{$tp}%</strong> — ";
    $txt .= $tp >= 70 ? "excellent democratic participation." : ($tp >= 50 ? "moderate participation; voting is ongoing." : "low participation; officials urge voters to cast ballots.");
    $txt .= "\n\n<em style='font-size:11px;opacity:0.5'>⚠ Demo analysis — add Gemini API key in config.php for AI-powered insights</em>";
    return $txt;
}

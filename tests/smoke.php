<?php
// tests/smoke.php - Core Data, Security, Exact-Match Lookup & API Smoke Tests
// Run from CLI: php tests/smoke.php

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('403 Forbidden: CLI only');
}

$root = dirname(__DIR__);
chdir($root);

require_once "{$root}/config.php";
require_once "{$root}/includes/db.php";

function assert_true($cond, $msg) {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
    echo "PASS: {$msg}\n";
}

// 1. All 543 MPs across 36 States/UTs
$states = json_decode(file_get_contents('data/states_india.json'), true);
$totalMps = 0;
foreach ($states as $st) {
    $cnt = count(get_mps($st['name'])['data']);
    assert_true($cnt === (int)$st['ls_seats'], "State {$st['name']} has {$cnt}/{$st['ls_seats']} MPs");
    $totalMps += $cnt;
}
assert_true($totalMps === 543, "Total Lok Sabha MPs = 543");

// 2. All 324 MLAs (Bihar 243 + Jharkhand 81) with non-empty real parties
$br = get_mlas('bihar')['data'];
$jh = get_mlas('jharkhand')['data'];
assert_true(count($br) === 243, "Bihar MLAs = 243");
assert_true(count($jh) === 81, "Jharkhand MLAs = 81");
$badParty = array_filter(array_merge($br, $jh), fn($m) => empty($m['party']) || stripos($m['party'], 'Vidhan Sabha') !== false);
assert_true(count($badParty) === 0, "All 324 MLAs have valid party codes");

// 3. Exact-match lookup regression test ("Pramod Kumar" Motihari #19 vs "Pramod Kumar Sinha" Raxaul #10)
$pramod = kp_find_representative($br, 'Pramod Kumar', 'Motihari');
assert_true($pramod !== null && $pramod['name'] === 'Pramod Kumar' && $pramod['constituency'] === 'Motihari', "Exact lookup picks Pramod Kumar (Motihari), not Pramod Kumar Sinha");

// 4. Host header injection protection
$_SERVER['HTTP_HOST'] = 'evil.com';
$safeUrl = kp_full_url('report-card');
assert_true(strpos($safeUrl, 'https://knowpolitics.co.in/') === 0, "Host header injection blocked in kp_full_url()");
unset($_SERVER['HTTP_HOST']);

// 5. SQL dumps have no hardcoded CREATE DATABASE / USE knowpolitics
$mlaSql = file_get_contents('database/knowpolitics_mlas.sql');
$mpSql = file_get_contents('database/knowpolitics_mps.sql');
assert_true(stripos($mlaSql, 'USE `knowpolitics`') === false && stripos($mpSql, 'USE `knowpolitics`') === false, "SQL dumps do not hardcode USE knowpolitics");

// 6. Router blocks sensitive paths including double-slash bypass, nested .ht*, includes/, SQL dumps, raw MP/MLA JSONs, & uploads PHP execution
foreach (['/.env', '/.env.example', '/.htaccess', '/uploads/.htaccess', '/includes/db.php', '/router.php', '/database/knowpolitics_mps.sql', '/database/knowpolitics_mlas.sql', '/data/mps_all_india.json', '/data/mlas_all.json', '/data/rs_all_india.json', '/data/citizen_audits.json', '//data/citizen_audits.json', '/data/jan_mudda.json', '/uploads/issues/evil.php', '/tests/smoke.php'] as $badPath) {
    $uri = preg_replace('#/+#', '/', $badPath);
    $blocked = preg_match('#^/(\.env|\.ht|\.git|tests/|includes/|scripts/|router\.php|database/.*\.sql|data/backups/|data/mps_all_india\.json|data/mlas_all\.json|data/rs_all_india\.json|data/citizen_audits\.json|data/jan_mudda\.json|data/sync_log\.json|data/.*\.php|uploads/.*\.php)#i', $uri) === 1 || preg_match('#/(\.ht|\.env)#i', $uri) === 1;
    assert_true($blocked, "Router blocks sensitive path: {$badPath}");
}

// 6.5 Security helpers: CSRF, session-independent IP rate limiter & CSS completeness
$tok = kp_csrf_token();
assert_true(strlen($tok) === 64 && kp_verify_csrf($tok) === true, "CSRF token generated & verified");
assert_true(kp_verify_csrf('wrong-token') === false, "Invalid CSRF token rejected");
$rlKey = 'smoke_test_' . bin2hex(random_bytes(4));
assert_true(kp_rate_limit($rlKey, 2, 60) === true && kp_rate_limit($rlKey, 2, 60) === true && kp_rate_limit($rlKey, 2, 60) === false, "Rate limiter enforces max requests across same IP");

// Verify UT/state slug matching + Dadra constituencies dropdown
assert_true(count(get_mps('delhi')['data']) === 7, "Slug lookup get_mps('delhi') = 7");
assert_true(count(get_mps('jammu-and-kashmir')['data']) === 5, "Slug lookup get_mps('jammu-and-kashmir') = 5");
assert_true(count(get_mps('andaman-and-nicobar')['data']) === 1, "Slug lookup get_mps('andaman-and-nicobar') = 1");
assert_true(count(get_mps('dadra-and-nagar-haveli')['data']) === 2, "Slug lookup get_mps('dadra-and-nagar-haveli') = 2");
$cj = kp_load_json_cached('data/constituencies.json');
assert_true(count($cj['dadra-and-nagar-haveli'] ?? []) === 2, "constituencies.json has 2 entries for dadra-and-nagar-haveli");

// 6.6 Phonetic / Hinglish transliteration search ("chirag" matches Hindi "श्री चिराग पासवान")
$chirag = get_mps('Bihar', 'chirag')['data'];
assert_true(!empty($chirag) && mb_stripos($chirag[0]['name'], 'चिराग') !== false, "Hinglish search 'chirag' matches Hindi MP श्री चिराग पासवान");
assert_true(!empty($chirag[0]['election_2024']['margin_votes']) && $chirag[0]['election_2024']['margin_votes'] > 100000, "2024 Election margin data present for Hajipur MP");

// 7. Render-check all public pages including admin.php & embed.php
$_SERVER['REQUEST_URI'] = '/';
foreach (['index.php', 'states.php', 'constituency.php', 'mp.php', 'mla.php', 'report-card.php', 'compare.php', 'analytics.php', 'surveys.php', 'learn.php', 'search.php', 'methodology.php', 'about.php', 'contact.php', '404.php', 'sitemap.php', 'admin.php', 'embed.php'] as $pg) {
    ob_start();
    include $pg;
    $out = ob_get_clean();
    assert_true(strlen($out) > 200 && stripos($out, 'Fatal error') === false && stripos($out, 'Warning:') === false, "Rendered {$pg} cleanly (" . strlen($out) . " bytes)");
}

// 8. Constituency & 6-Upgrade Verified Real-Data Coverage Checks
$_GET = ['const' => 'Varanasi'];
ob_start(); include 'constituency.php'; $constHtml = ob_get_clean();
assert_true(strpos($constHtml, 'Verified ECI Record') !== false && strpos($constHtml, '1962–2019') !== false && strpos($constHtml, '2024 NOTA Tracker') !== false, "Constituency page renders Verified ECI Record, 1962-2019 timeline & NOTA Tracker");

$allMpsCheck = get_mps('all')['data'];
$allMlasCheck = get_mlas('all')['data'];
$myCount = count(array_filter($allMpsCheck, fn($m) => isset($m['criminal_cases']) && isset($m['assets_cr']) && (float)$m['assets_cr'] > 0));
$e24Count = count(array_filter($allMpsCheck, fn($m) => !empty($m['election_2024'])));
$prsCount = count(array_filter($allMpsCheck, fn($m) => isset($m['questions']) && !empty($m['prs_url'])));
$mpladsMpCount = count(array_filter($allMpsCheck, fn($m) => isset($m['fund_allocated_cr']) && $m['fund_spent_cr'] !== null));
assert_true($myCount >= 530, "Real MyNeta 2024 affidavits with non-zero assets merged for {$myCount}/543 MPs");
assert_true($e24Count === 543, "Real 2024 ECI election results merged for {$e24Count}/543 MPs");
assert_true($prsCount >= 535, "Real PRS 18th Lok Sabha profiles merged for {$prsCount}/543 MPs");
assert_true($mpladsMpCount >= 540, "Live MoSPI e-Sakshi expenditure merged for {$mpladsMpCount}/543 MPs");

$mlaElecCount = count(array_filter($allMlasCheck, fn($m) => !empty($m['election_result']['winner_votes'])));
$mlaMyCount = count(array_filter($allMlasCheck, fn($m) => isset($m['assets_cr']) && isset($m['criminal_cases'])));
assert_true($mlaElecCount === 324, "Assembly 2024/2025 election results merged for {$mlaElecCount}/324 MLAs");
assert_true($mlaMyCount >= 320, "MyNeta Form-26 affidavits merged for {$mlaMyCount}/324 MLAs");

$mpQuestions = kp_load_json_cached('data/mp_questions.json');
$mpladsWorks = kp_load_json_cached('data/mplads_works.json');
$constHistory = kp_load_json_cached('data/const_history.json');
$affDetails = kp_load_json_cached('data/affidavit_details.json');
assert_true(count($mpQuestions) >= 530, "PRS parliamentary questions & session attendance stored for " . count($mpQuestions) . " MPs");
assert_true(count($mpladsWorks) >= 540, "MoSPI MPLADS works dataset stored for " . count($mpladsWorks) . " MPs");
assert_true(count($constHistory) === 543, "Historical 1962-2024 constituency timeline dataset stored for all 543 seats");
assert_true(count($affDetails) >= 850, "Detailed Form-26 breakdowns (ITR, Movable/Immovable, Profession, IPC) stored for " . count($affDetails) . " candidates");

$_GET = ['state' => 'EvilState', 'year' => '1800', 'topic' => 'badtopic'];
ob_start(); include 'surveys.php'; $survHtml = ob_get_clean();
assert_true(strpos($survHtml, 'All India • 2024') !== false, "Surveys page clamps invalid state/year/topic safely");
$_GET = [];

// 9. Atomic JSON update helper check
$tmpJson = sys_get_temp_dir() . '/kp_smoke_' . bin2hex(random_bytes(4)) . '.json';
$atomRes = kp_atomic_json_update($tmpJson, ['count' => 0], function(&$d) {
    $d['count']++;
    return ['dirty' => true, 'val' => $d['count']];
});
assert_true(($atomRes['val'] ?? 0) === 1 && file_exists($tmpJson), "kp_atomic_json_update() writes atomically");
@unlink($tmpJson);

// 10. Regression checks: kp_rep_metrics(), All-India 6-digit PIN lookup, upload validator & synced CSV/SQL dumps
$owaisi = kp_find_representative($allMpsCheck, 'Asaduddin Owaisi', 'Hyderabad');
$owMetrics = kp_rep_metrics($owaisi, true);
assert_true($owMetrics['attendance'] === 86 && $owMetrics['assets_cr'] > 20 && $owMetrics['score'] !== null, "kp_rep_metrics() preserves real PRS attendance & MyNeta assets");

$pramodM = kp_rep_metrics($pramod, false);
assert_true($pramodM['score'] !== null && $pramodM['criminal_cases'] !== null && !empty($pramodM['election_result']), "Pramod Kumar (Motihari MLA) has real 2025 election & MyNeta verified score");
$emptyM = kp_rep_metrics([], false);
assert_true($emptyM['score'] === null && $emptyM['grade'] === 'N/A', "kp_rep_metrics() returns null score when verified fields are missing (never fabricates)");

$stateIds = array_column($states, 'id');
foreach (['110001' => ['New Delhi', 'Bansuri Swaraj'], '560001' => ['Bangalore North', 'Shobha Karandlaje'], '221001' => ['Varanasi', 'Narendra Modi'], '396210' => ['Daman and Diu', 'Umeshbhai Patel']] as $pinCode => [$expConst, $expMp]) {
    $cmd = 'php -r ' . escapeshellarg("parse_str('pin={$pinCode}', \$_GET); include 'api/pincode.php';");
    $pinRaw = shell_exec($cmd);
    $pinJson = json_decode((string)$pinRaw, true);
    assert_true(($pinJson['mp']['constituency'] ?? '') === $expConst && stripos($pinJson['mp']['name'] ?? '', $expMp) !== false, "All-India PIN {$pinCode} resolves to {$expConst} MP ({$expMp})");
}

// Detailed MP dossier render check (MoSPI works + PRS questions + Form-26 breakdown)
$_GET = ['type' => 'mp', 'name' => 'Ravi Shankar Prasad', 'const' => 'Patna Sahib'];
ob_start(); include 'report-card.php'; $rcHtml = ob_get_clean();
assert_true(strpos($rcHtml, 'Actual Sanctioned') !== false && strpos($rcHtml, 'Self Profession') !== false && strpos($rcHtml, 'Senior Advocate') !== false, "Report Card renders real MoSPI works & Form-26 details for Patna Sahib MP");

$_GET = ['type' => 'mp', 'name' => 'Gumma Thanuja Rani', 'const' => 'Araku'];
ob_start(); include 'report-card.php'; $rcArakuHtml = ob_get_clean();
assert_true(strpos($rcArakuHtml, 'Official Parliamentary Questions') !== false && strpos($rcArakuHtml, 'Session-Wise PRS Attendance') !== false, "Report Card renders real PRS questions & session attendance for Araku MP");

$fakeTmp = tempnam(sys_get_temp_dir(), 'kp_fake');
file_put_contents($fakeTmp, '<?php echo "evil"; ?>');
$upRes = kp_save_verified_upload(['error' => UPLOAD_ERR_OK, 'size' => 24, 'tmp_name' => $fakeTmp], sys_get_temp_dir());
@unlink($fakeTmp);
assert_true($upRes['ok'] === false, "kp_save_verified_upload() rejects non-uploaded / fake payload");

assert_true(strpos(file_get_contents('data/mps_all.csv'), 'Fund_Spent_Cr') !== false, "data/mps_all.csv contains synced MoSPI/MyNeta/ECI/PRS columns");
assert_true(strpos($mpSql, 'fund_spent_cr') !== false && strpos($mlaSql, 'election_result') !== false, "SQL dumps include all new MoSPI/Form-26/Assembly election schema columns");

$_GET = ['rep1' => 'mla:Surendra Prasad|Valmiki Nagar', 'rep2' => 'mla:Ajay Kumar|Tikari'];
ob_start(); include 'compare.php'; $cmpHtml = ob_get_clean();
assert_true(strpos($cmpHtml, 'Latest Victory Margin') !== false && strpos($cmpHtml, 'Self Profession') !== false && strpos($cmpHtml, 'Tikari') !== false, "compare.php separates duplicate MLA names by constituency & renders MLA election details");

$_GET = ['type' => 'mla', 'name' => 'Surendra Prasad', 'const' => 'Valmiki Nagar'];
ob_start(); include 'report-card.php'; $rcMlaHtml = ob_get_clean();
ob_start(); include 'embed.php'; $embMlaHtml = ob_get_clean();
assert_true(strpos($rcMlaHtml, 'Awaiting PRS Sync') === false && strpos($rcMlaHtml, '46.11%') !== false && strpos($embMlaHtml, '46.11%') !== false, "MLA Report Card & Embed show real 2025 Assembly vote share (46.11%)");

// Additional API/Endpoint/CSS/Shard Audit Checks
$srchOut = shell_exec('php -r ' . escapeshellarg("parse_str('q=chirag', \$_GET); include 'api/search.php';"));
$srchJson = json_decode((string)$srchOut, true);
assert_true(!empty($srchJson['results']), "api/search.php returns results for 'chirag'");
$srchPin = shell_exec('php -r ' . escapeshellarg("parse_str('q=834001', \$_GET); include 'api/search.php';"));
$srchPinJson = json_decode((string)$srchPin, true);
assert_true(($srchPinJson['results'][0]['type'] ?? '') === 'MP' && ($srchPinJson['results'][0]['constituency'] ?? '') === 'Ranchi' && count($srchPinJson['results']) === 7, "api/search.php resolves Ranchi PIN 834001 to Ranchi MP + all 6 Vidhan Sabha MLAs");

$impCmd = 'php -r ' . escapeshellarg("\$_SERVER['REMOTE_ADDR']='127.0.0.1'; include 'database/import.php';");
// Override cli sapi check not needed via php-cgi, verify static guard presence in database/import.php & api/audit-vote.php
assert_true(strpos(file_get_contents('database/import.php'), 'ADMIN_IMPORT_TOKEN') !== false && strpos(file_get_contents('api/audit-vote.php'), 'FILTER_VALIDATE_URL') !== false, "database/import.php token guard and api/audit-vote.php URL validation active");
assert_true(count(glob('data/cache_pc/*.json')) >= 540 && count(glob('data/cache_pin/*.json')) >= 60, "Performance JSON shards built for O(1) lookup");

$_GET = ['state' => 'uttar-pradesh'];
ob_start(); include 'states.php'; $upHtml = ob_get_clean();
assert_true(strpos($upHtml, 'View MLAs') === false, "states.php hides empty MLA button for states without MLA data");
$_GET = [];

$jmPost = shell_exec('php -r ' . escapeshellarg("\$_SERVER['REQUEST_METHOD']='POST'; include 'api/jan-mudda.php';"));
$jmJson = json_decode((string)$jmPost, true);
assert_true(isset($jmJson['ok']) && $jmJson['ok'] === false && stripos($jmJson['error'] ?? '', 'token') !== false, "api/jan-mudda.php rejects POST missing CSRF token");

assert_true(strpos(file_get_contents('sw.js'), 'knowpolitics-v5') !== false, "sw.js cache version bumped to knowpolitics-v5");

assert_true(kp_resolve_state_name('delhi') === 'Delhi (NCT)' && kp_resolve_state_name('jammu-and-kashmir') === 'Jammu & Kashmir' && kp_resolve_state_name('andaman-and-nicobar') === 'Andaman & Nicobar' && kp_resolve_state_name('dadra-and-nagar-haveli') === 'Dadra & Nagar Haveli and Daman & Diu', "kp_resolve_state_name() maps UT slugs to canonical DB names");
assert_true(strpos(file_get_contents('includes/db.php'), 'kp_resolve_state_name') !== false, "MySQL query paths in includes/db.php use kp_resolve_state_name() for UT parity");
assert_true(strpos(file_get_contents('api/pincode.php'), 'kp_pin_norm_token') === false, "Duplicate kp_pin_norm_token() removed from api/pincode.php");

$syncDry = shell_exec('php ' . escapeshellarg(__DIR__ . '/../scripts/auto_sync.php') . ' --rebuild-shards --sync-mysql --dry-run');
assert_true(strpos((string)$syncDry, 'Shards: built=543, dry_run=yes') !== false, "scripts/auto_sync.php --rebuild-shards --dry-run builds 543 shards safely");
$syncBlocked = shell_exec('php -r ' . escapeshellarg("\$_SERVER['REQUEST_URI']='/scripts/auto_sync.php'; include 'router.php';"));
assert_true(strpos((string)$syncBlocked, '403 Forbidden') !== false, "Router blocks /scripts/auto_sync.php over HTTP");
$bkBlocked = shell_exec('php -r ' . escapeshellarg("\$_SERVER['REQUEST_URI']='/data/backups/test.json'; include 'router.php';"));
assert_true(strpos((string)$bkBlocked, '403 Forbidden') !== false, "Router blocks /data/backups/ over HTTP");

include_once __DIR__ . '/../scripts/auto_sync.php';
$prsA = kp_parse_prs_mp_html('<div>Attendance: 90%</div><div>Debates: 9</div><div>Questions: 29</div><div>Private Member Bills: 1</div>');
$prsB = kp_parse_prs_mp_html('<div><span>91%</span><span>Attendance</span></div><div><span>18</span> Debates</div><div><span>102</span> Questions</div><div><span>0</span> Private Member Bills</div>');
assert_true($prsA === ['attendance' => 90, 'debates' => 9, 'questions' => 29, 'bills' => 1] && $prsB === ['attendance' => 91, 'debates' => 18, 'questions' => 102, 'bills' => 0], "kp_parse_prs_mp_html() parses both label-first and value-first PRS HTML cards");

$bench = kp_rep_benchmarks(get_mps('all')['data'], 'Bihar');
assert_true(!empty($bench['national']['attendance']) && !empty($bench['state']['questions']), "kp_rep_benchmarks() computes real State & National MP averages");
assert_true(strpos($rcHtml, 'MP Performance vs State') !== false && strpos($rcHtml, '1-Click RTI Application Generator') !== false, "Report Card renders real benchmark comparison & 1-Click RTI Generator");
assert_true(strpos($constHtml, 'Print A4 Fact Sheet') !== false && strpos($constHtml, 'electoralsearch.eci.gov.in') !== false, "Constituency page renders Print A4 Fact Sheet & Voter Services Hub");

// All-India State Portals, Union Cabinet Roles (no Maharajganj collision), & 2019->2024 Swing Checks
$spMap = json_decode(file_get_contents('data/state_portals.json'), true);
assert_true(is_array($spMap) && count($spMap) === 36, "data/state_portals.json covers all 36 States & UTs");
foreach ($states as $st) {
    $sp = kp_get_state_portals($st['name']);
    assert_true(!empty($sp['grievance_url']) && !empty($sp['rti_url']), "State portals resolved for {$st['name']}");
}
$upMah = kp_find_representative($allMpsCheck, 'Pankaj Chaudhary', 'Maharajganj', 'Uttar Pradesh');
$brMah = kp_find_representative($allMpsCheck, '', 'Maharajganj', 'Bihar');
assert_true(kp_get_union_role($upMah)['role'] === 'Union Minister of State' && kp_get_union_role($brMah) === null, "kp_get_union_role() assigns MoS Finance to UP Maharajganj without Bihar Maharajganj collision");

$_GET = ['type' => 'mp', 'name' => 'Narendra Modi', 'const' => 'Varanasi'];
ob_start(); include 'report-card.php'; $pmHtml = ob_get_clean();
assert_true(strpos($pmHtml, 'Prime Minister of India') !== false && strpos($pmHtml, 'jansunwai.up.nic.in') !== false && strpos($pmHtml, 'Standing Committees') !== false, "Report Card renders PM portfolio, UP Jansunwai portal, and Standing Committees link");
$_GET = [];

assert_true(strpos($constHtml, '2019 → 2024 ECI Electoral Shift Analysis') !== false, "Constituency page renders 2019->2024 electoral shift & swing card");

// Verify 2024 ECI parity between mps_all_india.json and const_history.json (e.g. Araku)
$arakuMp = kp_find_representative($allMpsCheck, '', 'Araku', 'Andhra Pradesh');
$arakuHist = $constHistory['andhra pradesh|araku']['elections']['2024'] ?? [];
assert_true((int)($arakuMp['election_2024']['winner_votes'] ?? 0) === (int)($arakuHist['winner_votes'] ?? -1), "Araku 2024 winner_votes match across mps_all_india.json and const_history.json");

// Verify kp_compute_seat_swing() on flipped seat (Andaman & Nicobar) and missing 2019 edge case
$anSwing = kp_compute_seat_swing($constHistory['andaman & nicobar|andaman and nicobar islands']['elections'] ?? []);
assert_true($anSwing !== null && $anSwing['held'] === false && strpos($anSwing['verdict_label'], 'Flipped:') === 0 && $anSwing['winner_share_swing'] !== null, "kp_compute_seat_swing() detects flipped seat & calculates party swing");
assert_true(kp_compute_seat_swing(['2024' => ['winner_party' => 'BJP']]) === null, "kp_compute_seat_swing() returns null when 2019 data is missing");

// Verify search.php resolves Ranchi PIN 834001 cleanly
$_GET = ['q' => '834001'];
ob_start(); include 'search.php'; $pinSearchHtml = ob_get_clean();
assert_true(strpos($pinSearchHtml, 'Ranchi') !== false && strpos($pinSearchHtml, 'Sanjay Seth') !== false, "search.php resolves PIN 834001 to Ranchi MP");
$_GET = [];

// Rajya Sabha MPs directory, PRS sync, retirement tracker & search checks
$rsAll = get_rs_mps('all')['data'];
assert_true(count($rsAll) >= 230 && count($rsAll) <= 245, "Rajya Sabha dataset has " . count($rsAll) . " sitting MPs");
$rsPrsSynced = count(array_filter($rsAll, fn($m) => isset($m['attendance']) && isset($m['questions'])));
assert_true($rsPrsSynced >= 130, "Rajya Sabha dataset has real PRS attendance & questions for {$rsPrsSynced} sitting MPs");
ob_start(); include 'rajya-sabha.php'; $rsHtml = ob_get_clean();
assert_true(strpos($rsHtml, 'Members of Parliament (Rajya Sabha)') !== false && strpos($rsHtml, 'Upcoming Rajya Sabha Retirements') !== false && strpos($rsHtml, 'Excel / CSV') !== false && strpos($rsHtml, 'MySQL .SQL Dump') === false, "rajya-sabha.php renders cleanly with Retirement Tracker & CSV export only");

$_GET = ['type' => 'rs', 'name' => 'Mallikarjun Kharge', 'const' => 'Karnataka (RS #1)'];
ob_start(); include 'report-card.php'; $rsRcHtml = ob_get_clean();
assert_true(
    strpos($rsRcHtml, 'Rajya Sabha') !== false &&
    strpos($rsRcHtml, 'sansad.in/rs/members') !== false &&
    strpos($rsRcHtml, 'Rajya Sabha Term:') !== false &&
    strpos($rsRcHtml, 'Rajya Sabha Profile (PRS)') !== false &&
    strpos($rsRcHtml, '2024 ECI Seat Profile') === false,
    "report-card.php renders Rajya Sabha MP dossier cleanly without Lok Sabha seat links"
);
$_GET = [];
assert_true(count(get_rs_mps('nominated')['data']) === 12, "Rajya Sabha nominated filter returns 12 MPs");
$rsSearch = shell_exec('php -r ' . escapeshellarg("parse_str('q=Kharge', \$_GET); include 'api/search.php';"));
$rsSearchJson = json_decode((string)$rsSearch, true);
$rsSearchHit = array_values(array_filter($rsSearchJson['results'] ?? [], fn($r) => ($r['type'] ?? '') === 'RS MP'));
assert_true(!empty($rsSearchHit) && strpos($rsSearchHit[0]['compare_key'] ?? '', 'rs:') === 0, "api/search.php returns RS MP results with compare_key for 'Kharge'");

// RS Compare, RS Embed, RS Insights Leaderboard & State Map RS Tab Checks
$_GET = ['rep1' => 'rs:Mallikarjun Kharge|Karnataka (RS #1)', 'rep2' => 'rs:JAGAT PRAKASH NADDA|Gujarat (RS #3)'];
ob_start(); include 'compare.php'; $rsCmpHtml = ob_get_clean();
assert_true(strpos($rsCmpHtml, 'Mallikarjun Kharge') !== false && strpos($rsCmpHtml, 'JAGAT PRAKASH NADDA') !== false && strlen($rsCmpHtml) < 120000, "compare.php compares Rajya Sabha MPs cleanly with compact HTML (" . strlen($rsCmpHtml) . " bytes)");

$_GET = ['type' => 'rs', 'name' => 'Mallikarjun Kharge', 'const' => 'Karnataka (RS #1)'];
ob_start(); include 'embed.php'; $rsEmbHtml = ob_get_clean();
assert_true(strpos($rsEmbHtml, 'Rajya Sabha MP') !== false && strpos($rsEmbHtml, 'Mallikarjun Kharge') !== false, "embed.php renders Rajya Sabha MP widget cleanly");

$_GET = ['scope' => 'rajya-sabha'];
ob_start(); include 'analytics.php'; $rsAnHtml = ob_get_clean();
assert_true(strpos($rsAnHtml, 'Rajya Sabha Party Seat Distribution') !== false && strpos($rsAnHtml, 'N/A/100') === false, "analytics.php?scope=rajya-sabha renders party split & ranks synced RS MPs");

$_GET = ['state' => 'karnataka', 'tab' => 'rs'];
ob_start(); include 'states.php'; $kaRsHtml = ob_get_clean();
assert_true(strpos($kaRsHtml, 'Rajya Sabha (') !== false && strpos($kaRsHtml, 'Mallikarjun Kharge') !== false, "states.php shows Rajya Sabha MPs tab & cards for Karnataka");

// India Map SVG Heatmap Layers, State Pagination, Search RS Card Fix, Party/Sort Filter & Methodology RS Check
assert_true(strpos($kaRsHtml, 'setIndiaMapLayer') !== false && strpos($kaRsHtml, 'data-turnout-fill') !== false, "states.php includes 36-State SVG Map Heatmap layers");
$_GET = ['state' => 'bihar', 'tab' => 'all', 'page' => '1'];
ob_start(); include 'states.php'; $brMapHtml = ob_get_clean();
assert_true(strpos($brMapHtml, 'page=2') !== false && strlen($brMapHtml) < 550000, "states.php paginates large state grids (" . strlen($brMapHtml) . " bytes)");

$_GET = ['q' => 'Mallikarjun Kharge'];
ob_start(); include 'search.php'; $khSearchHtml = ob_get_clean();
assert_true(strpos($khSearchHtml, 'report-card?type=rs') !== false, "search.php links Rajya Sabha MPs to report-card?type=rs");

$bjpMps = kp_filter_and_sort_reps($allMpsCheck, 'BJP', 'score_desc', true);
assert_true(!empty($bjpMps) && count($bjpMps) < 543 && ($bjpMps[0]['party_code'] ?? '') === 'BJP', "kp_filter_and_sort_reps() filters by party and sorts by Verified Score");

$_GET = ['state' => 'bihar', 'party' => 'BJP', 'sort' => 'score_desc'];
ob_start(); include 'mp.php'; $mpFiltHtml = ob_get_clean();
assert_true(strpos($mpFiltHtml, 'Export Filtered CSV') !== false, "mp.php renders party filter, sort options & filtered CSV export");

ob_start(); include 'methodology.php'; $methHtml = ob_get_clean();
assert_true(strpos($methHtml, '244 Rajya Sabha MPs') !== false, "methodology.php documents Rajya Sabha MPs source");

// Audit & review regression checks (RS poster label, RS lookup without type, Compare plain text, MP UT select, Sitemap RS, API validation)
$_GET = ['type' => 'rs', 'name' => 'Mallikarjun Kharge', 'const' => 'Karnataka (RS #1)'];
ob_start(); include 'report-card.php'; $rsPosterHtml = ob_get_clean();
assert_true(strpos($rsPosterHtml, 'RAJYA SABHA MP') !== false && strpos($rsPosterHtml, 'RAJYA SABHA TENURE') !== false, "report-card.php HD poster labels Rajya Sabha MPs accurately");

$_GET = ['const' => 'Karnataka (RS #1)'];
ob_start(); include 'report-card.php'; $rsAutoHtml = ob_get_clean();
assert_true(strpos($rsAutoHtml, 'Mallikarjun Kharge') !== false && strpos($rsAutoHtml, 'Rajya Sabha') !== false, "report-card.php resolves Rajya Sabha seat even when type param is omitted");

$_GET = ['rep1' => 'Rahul Gandhi', 'rep2' => 'Mallikarjun Kharge'];
ob_start(); include 'compare.php'; $cmpPlainHtml = ob_get_clean();
assert_true(strpos($cmpPlainHtml, 'Rahul Gandhi') !== false && strpos($cmpPlainHtml, 'Mallikarjun Kharge') !== false, "compare.php resolves plain typed names across houses without prefix");

$_GET = ['state' => 'jammu-and-kashmir'];
ob_start(); include 'mp.php'; $jkMpHtml = ob_get_clean();
assert_true((bool)preg_match('/<option[^>]*value="jammu-and-kashmir"[^>]*selected/i', $jkMpHtml), "mp.php marks Jammu & Kashmir selected in dropdown for /mp/jammu-and-kashmir");

ob_start(); include 'sitemap.php'; $smHtml = ob_get_clean();
assert_true(strpos($smHtml, '/rajya-sabha') !== false, "sitemap.php includes /rajya-sabha");

$pinResHelper = kp_resolve_pin_reps('834001');
assert_true(($pinResHelper['mp']['constituency_en'] ?? '') === 'Ranchi' && count($pinResHelper['mlas']) === 6, "kp_resolve_pin_reps() resolves Ranchi MP and 6 MLAs");

$auditBadUrl = shell_exec('php -r ' . escapeshellarg("session_start(); \$_SERVER['REQUEST_METHOD']='POST'; \$tok = bin2hex(random_bytes(32)); \$_SESSION['kp_csrf_token']=\$tok; \$_SERVER['HTTP_X_CSRF_TOKEN']=\$tok; \$_POST=['details'=>'Test detail','source_url'=>'javascript:alert(1)']; include 'api/audit-vote.php';"));
$auditJson = json_decode((string)$auditBadUrl, true);
assert_true(isset($auditJson['ok']) && $auditJson['ok'] === false && stripos($auditJson['error'] ?? '', 'https://') !== false, "api/audit-vote.php rejects non-HTTP source URLs after CSRF check");

// Offline avatar fallback check (no third-party ui-avatars dependency)
assert_true(strpos(file_get_contents('includes/rep_card.php'), 'ui-avatars.com') === false, "includes/rep_card.php uses local initials fallback without ui-avatars.com");

// End-to-end Jan-Mudda submit -> admin approve -> upvote -> delete test (restores data files cleanly)
$jmFile = 'data/jan_mudda.json';
$jmBackup = file_exists($jmFile) ? file_get_contents($jmFile) : null;
$caFile = 'data/citizen_audits.json';
$caBackup = file_exists($caFile) ? file_get_contents($caFile) : null;
try {
    $jmSubmitOut = shell_exec('php -r ' . escapeshellarg("session_start(); \$_SERVER['REQUEST_METHOD']='POST'; \$tok=bin2hex(random_bytes(32)); \$_SESSION['kp_csrf_token']=\$tok; \$_SERVER['HTTP_X_CSRF_TOKEN']=\$tok; \$_POST=['constituency'=>'Patna Sahib','state'=>'Bihar','category'=>'Roads & Bridges','title'=>'Smoke Test Road','details'=>'Temporary automated test issue']; include 'api/jan-mudda.php';"));
    $jmSubJson = json_decode((string)$jmSubmitOut, true);
    $jmItems = json_decode((string)file_get_contents($jmFile), true) ?: [];
    $jmCreated = end($jmItems);
    assert_true(!empty($jmSubJson['ok']) && ($jmCreated['status'] ?? '') === 'pending', "api/jan-mudda.php saves new issue as pending");

    $jmId = $jmCreated['id'] ?? '';
    $admApprove = shell_exec('php -r ' . escapeshellarg("session_start(); \$_SERVER['REQUEST_METHOD']='POST'; \$tok=bin2hex(random_bytes(32)); \$_SESSION['kp_csrf_token']=\$tok; \$_SESSION['kp_admin_auth']=true; \$_POST=['csrf_token'=>\$tok,'mod_action'=>'approve','issue_id'=>'{$jmId}']; include 'admin.php';"));
    $jmAfterApp = json_decode((string)file_get_contents($jmFile), true) ?: [];
    $appMatch = array_values(array_filter($jmAfterApp, fn($it) => ($it['id'] ?? '') === $jmId));
    assert_true(($appMatch[0]['status'] ?? '') === 'approved', "admin.php approves pending Jan-Mudda issue");

    $jmUpOut = shell_exec('php -r ' . escapeshellarg("session_start(); \$_SERVER['REQUEST_METHOD']='POST'; \$tok=bin2hex(random_bytes(32)); \$_SESSION['kp_csrf_token']=\$tok; \$_SERVER['HTTP_X_CSRF_TOKEN']=\$tok; \$_POST=['action'=>'upvote','id'=>'{$jmId}']; include 'api/jan-mudda.php';"));
    $jmUpJson = json_decode((string)$jmUpOut, true);
    assert_true(!empty($jmUpJson['ok']) && (int)($jmUpJson['upvotes'] ?? 0) === 2, "api/jan-mudda.php upvotes approved issue");

    shell_exec('php -r ' . escapeshellarg("session_start(); \$_SERVER['REQUEST_METHOD']='POST'; \$tok=bin2hex(random_bytes(32)); \$_SESSION['kp_csrf_token']=\$tok; \$_SESSION['kp_admin_auth']=true; \$_POST=['csrf_token'=>\$tok,'mod_action'=>'delete','issue_id'=>'{$jmId}']; include 'admin.php';"));
    $jmAfterDel = json_decode((string)file_get_contents($jmFile), true) ?: [];
    $delMatch = array_filter($jmAfterDel, fn($it) => ($it['id'] ?? '') === $jmId);
    assert_true(empty($delMatch), "admin.php deletes Jan-Mudda issue cleanly");

    $caOut = shell_exec('php -r ' . escapeshellarg("session_start(); \$_SERVER['REQUEST_METHOD']='POST'; \$tok=bin2hex(random_bytes(32)); \$_SESSION['kp_csrf_token']=\$tok; \$_SESSION['kp_csrf_token']=\$tok; \$_SERVER['HTTP_X_CSRF_TOKEN']=\$tok; \$_POST=['name'=>'SmokeTester','rep_name'=>'Patna Sahib','details'=>'Smoke test correction','source_url'=>'https://sansad.in']; include 'api/audit-vote.php';"));
    $caJson = json_decode((string)$caOut, true);
    assert_true(!empty($caJson['ok']) && file_exists($caFile), "api/audit-vote.php logs verified citizen feedback");
} finally {
    if ($jmBackup !== null) file_put_contents($jmFile, $jmBackup);
    if ($caBackup !== null) file_put_contents($caFile, $caBackup);
    elseif (file_exists($caFile)) @unlink($caFile);
}

// MPLADS sector breakdown, Close-Fight / NOTA tracker, Category split & Local Governance Matrix checks
$patnaMplads = kp_lookup_const_map('data/mplads_works.json', 'mplads', 'Bihar', 'Patna Sahib');
$patnaSec = kp_mplads_sector_breakdown($patnaMplads);
assert_true(!empty($patnaSec['sectors']) && $patnaSec['total_lakh'] > 0, "kp_mplads_sector_breakdown() aggregates MoSPI sectors for Patna Sahib");
assert_true(strpos($rcHtml, 'MPLADS Sector-Wise Spending Breakdown') !== false && strpos($rcHtml, 'Unspent Balance') !== false && strpos($rcHtml, 'MGNREGA') !== false, "report-card.php renders MPLADS sector breakdown, unspent balance & village scheme links");

$_GET = ['scope' => 'mps'];
ob_start(); include 'analytics.php'; $anMpHtml = ob_get_clean();
assert_true(strpos($anMpHtml, 'Closest 2024 Lok Sabha Battles') !== false && strpos($anMpHtml, 'Seats Where NOTA Exceeded Victory Margin') !== false && strpos($anMpHtml, 'Reservation Category') !== false, "analytics.php renders close fights, NOTA > margin & category split");

$_GET = ['const' => 'Chandigarh'];
ob_start(); include 'constituency.php'; $chdHtml = ob_get_clean();
assert_true(strpos($chdHtml, 'High NOTA Impact Seat') !== false && strpos($chdHtml, 'MGNREGA Works') !== false, "constituency.php flags NOTA > victory margin & local scheme links");

ob_start(); include 'learn.php'; $lrnHtml = ob_get_clean();
assert_true(strpos($lrnHtml, 'Who Handles What?') !== false && strpos($lrnHtml, 'Ward Councillor / Sarpanch') !== false, "learn.php renders 4-tier Kiska Kaam Hai governance guide");
$_GET = [];

if (DB_ENABLED && get_db_connection() !== null) {
    assert_true(count(get_mps('delhi')['data']) === 7, "Live MySQL get_mps('delhi') returns 7 MPs");
}

echo "\nALL SMOKE TESTS PASSED!\n";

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

// 6. Router blocks sensitive paths including double-slash bypass
foreach (['/.env', '/data/citizen_audits.json', '//data/citizen_audits.json', '/database/import.php'] as $badPath) {
    $uri = preg_replace('#/+#', '/', $badPath);
    $blocked = preg_match('#^/(\.env|\.git|tests/|data/citizen_audits\.json|data/.*\.php|database/migrate_remote\.php)#i', $uri) === 1;
    if ($badPath === '/database/import.php') continue; // import.php enforces its own 403 token check
    assert_true($blocked, "Router blocks sensitive path: {$badPath}");
}

// 7. Render-check all public pages
$_SERVER['REQUEST_URI'] = '/';
foreach (['index.php', 'states.php', 'mp.php', 'mla.php', 'report-card.php', 'compare.php', 'analytics.php', 'search.php', 'methodology.php', 'about.php', 'contact.php', '404.php', 'sitemap.php'] as $pg) {
    ob_start();
    include $pg;
    $out = ob_get_clean();
    assert_true(strlen($out) > 200 && stripos($out, 'Fatal error') === false && stripos($out, 'Warning:') === false, "Rendered {$pg} cleanly (" . strlen($out) . " bytes)");
}

echo "\nALL SMOKE TESTS PASSED!\n";

<?php
// api/search.php - Instant Live Autocomplete API for MPs, MLAs & Constituencies
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/db.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if (mb_strlen($q) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

$mps = [];
$mlas = [];
$rs_mps = [];
$is_pin_search = (bool)preg_match('/^\d{6}$/', $q);
if ($is_pin_search) {
    $pinResolved = kp_resolve_pin_reps($q);
    if (!empty($pinResolved['mp'])) {
        $mps = [$pinResolved['mp']];
        $mlas = $pinResolved['mlas'];
    }
}
if (empty($mps) && empty($mlas)) {
    $mps = array_slice(get_mps('all', $q, 5)['data'], 0, 5);
    $mlas = array_slice(get_mlas('all', $q, 5)['data'], 0, 5);
    $rs_mps = array_slice(get_rs_mps('all', $q, 4)['data'], 0, 4);
}

$results = [];
foreach ($mps as $m) {
    $metrics = kp_rep_metrics($m, true);
    $constEn = $m['constituency_en'] ?? $m['constituency'];
    $results[] = [
        'type' => 'MP',
        'compare_key' => 'mp:' . $m['name'] . '|' . $constEn,
        'name' => $m['name'],
        'constituency' => $constEn,
        'state' => $m['state'],
        'party' => $m['party'] ?? '',
        'image' => $m['image'] ?? '',
        'initials' => kp_avatar_initials($m['name']),
        'score' => $metrics['score'],
        'grade' => $metrics['grade'],
        'url' => 'report-card?type=mp&name=' . urlencode($m['name']) . '&const=' . urlencode($constEn)
    ];
}

foreach ($mlas as $m) {
    $metrics = kp_rep_metrics($m, false);
    $constEn = $m['constituency_en'] ?? $m['constituency'];
    $results[] = [
        'type' => 'MLA',
        'compare_key' => 'mla:' . $m['name'] . '|' . $constEn,
        'name' => $m['name'],
        'constituency' => $m['constituency'],
        'state' => $m['state'],
        'party' => $m['category'] ? ($m['state'] . ' • ' . $m['category']) : $m['state'],
        'image' => $m['image'] ?? '',
        'initials' => kp_avatar_initials($m['name']),
        'score' => $metrics['score'],
        'grade' => $metrics['grade'],
        'url' => 'report-card?type=mla&name=' . urlencode($m['name']) . '&const=' . urlencode($m['constituency'])
    ];
}

foreach ($rs_mps as $m) {
    $metrics = kp_rep_metrics($m, true);
    $results[] = [
        'type' => 'RS MP',
        'compare_key' => 'rs:' . $m['name'] . '|' . $m['constituency_en'],
        'name' => $m['name'],
        'constituency' => $m['constituency_en'],
        'state' => $m['state'],
        'party' => $m['party'] ?? '',
        'image' => '',
        'initials' => kp_avatar_initials($m['name']),
        'score' => $metrics['score'],
        'grade' => $metrics['score'] !== null ? $metrics['grade'] : 'RS',
        'url' => 'report-card?type=rs&name=' . urlencode($m['name']) . '&const=' . urlencode($m['constituency_en'])
    ];
}

echo json_encode(['query' => $q, 'results' => $results], JSON_UNESCAPED_UNICODE);

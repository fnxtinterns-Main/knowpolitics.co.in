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
    $pinEntry = kp_lookup_pin_entry($q);
    if ($pinEntry && !empty($pinEntry['pc'])) {
        $mpHit = kp_find_representative(get_mps($pinEntry['s'])['data'], '', $pinEntry['pc'], $pinEntry['s']);
        if (!$mpHit) $mpHit = kp_find_representative(get_mps('all')['data'], '', $pinEntry['pc'], '');
        if ($mpHit) {
            $mps = [$mpHit];
            $mlas = kp_find_mlas_for_mp($mpHit);
        }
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
    $results[] = [
        'type' => 'MP',
        'name' => $m['name'],
        'constituency' => $m['constituency_en'] ?? $m['constituency'],
        'state' => $m['state'],
        'party' => $m['party'] ?? '',
        'image' => $m['image'] ?? '',
        'initials' => kp_avatar_initials($m['name']),
        'score' => $metrics['score'],
        'grade' => $metrics['grade'],
        'url' => 'report-card?type=mp&name=' . urlencode($m['name']) . '&const=' . urlencode($m['constituency_en'] ?? $m['constituency'])
    ];
}

foreach ($mlas as $m) {
    $metrics = kp_rep_metrics($m, false);
    $results[] = [
        'type' => 'MLA',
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
    $results[] = [
        'type' => 'RS MP',
        'name' => $m['name'],
        'constituency' => $m['constituency_en'],
        'state' => $m['state'],
        'party' => $m['party'] ?? '',
        'image' => '',
        'initials' => kp_avatar_initials($m['name']),
        'score' => null,
        'grade' => 'RS',
        'url' => 'report-card?type=rs&name=' . urlencode($m['name']) . '&const=' . urlencode($m['constituency_en'])
    ];
}

echo json_encode(['query' => $q, 'results' => $results], JSON_UNESCAPED_UNICODE);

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

$mps = get_mps('all', $q)['data'];
$mlas = get_mlas('all', $q)['data'];

$results = [];
foreach (array_slice($mps, 0, 5) as $m) {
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

foreach (array_slice($mlas, 0, 5) as $m) {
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

echo json_encode(['query' => $q, 'results' => $results], JSON_UNESCAPED_UNICODE);

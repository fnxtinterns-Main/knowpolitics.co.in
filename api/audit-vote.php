<?php
// api/audit-vote.php - CSRF-Protected, Rate-Limited Data Correction & Verification Submission API
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!kp_rate_limit('audit_correction', 20, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many requests. Please slow down.']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['csrf_token'] ?? '');
if (!kp_verify_csrf($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Security token expired. Please refresh the page.']);
    exit;
}

$now = time();
$last_sub = (int)($_SESSION['last_correction_ts'] ?? 0);
if ($now - $last_sub < 60) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Please wait 60 seconds before submitting another correction.']);
    exit;
}

$name = mb_substr(trim($payload['name'] ?? 'Citizen'), 0, 100);
$rep_name = mb_substr(trim($payload['rep_name'] ?? ''), 0, 150);
$details = mb_substr(trim($payload['details'] ?? ''), 0, 1000);
$source_url = mb_substr(trim($payload['source_url'] ?? ''), 0, 300);

if ($source_url !== '' && (!preg_match('#^https?://#i', $source_url) || filter_var($source_url, FILTER_VALIDATE_URL) === false)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Official source URL must begin with https:// or http://.']);
    exit;
}

if ($details === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Please provide verification details or official source link.']);
    exit;
}

$store_file = dirname(__DIR__) . '/data/citizen_audits.json';
$res = kp_atomic_json_update($store_file, ['feedback' => []], function(&$store) use ($name, $rep_name, $details, $source_url) {
    if (!isset($store['feedback'])) $store['feedback'] = [];
    if (count($store['feedback']) >= 500) {
        $store['feedback'] = array_slice($store['feedback'], -499);
    }
    $store['feedback'][] = [
        'id' => 'FB-' . time() . '-' . random_int(100, 999),
        'submitted_by' => $name ?: 'Anonymous Citizen',
        'representative' => $rep_name,
        'details' => $details,
        'source_url' => $source_url,
        'created_at' => date('c')
    ];
    return ['dirty' => true];
});

if ($res === null) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not save submission.']);
    exit;
}

$_SESSION['last_correction_ts'] = $now;
echo json_encode(['ok' => true, 'message' => 'Thank you! Your official data correction / feedback has been logged for editorial verification.']);

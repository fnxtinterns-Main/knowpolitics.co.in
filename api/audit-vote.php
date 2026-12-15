<?php
// api/audit-vote.php - Atomic, Rate-Limited Citizen Ground Audit Voting & Feedback API
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config.php';

$store_file = dirname(__DIR__) . '/data/citizen_audits.json';

function kp_update_audit_store($store_file, callable $mutator) {
    $fp = fopen($store_file, 'c+');
    if (!$fp) {
        return null;
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return null;
    }
    $size = filesize($store_file);
    $raw = $size > 0 ? fread($fp, $size) : '';
    $store = json_decode($raw, true);
    if (!is_array($store)) {
        $store = ['projects' => [], 'feedback' => []];
    }
    if (!isset($store['projects'])) $store['projects'] = [];
    if (!isset($store['feedback'])) $store['feedback'] = [];

    $result = $mutator($store);

    if ($result['dirty'] ?? false) {
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
    }
    flock($fp, LOCK_UN);
    fclose($fp);
    return $result;
}

// GET: return counts for a project or all projects
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $store = kp_load_json_cached('data/citizen_audits.json');
    $project_id = trim($_GET['project_id'] ?? '');
    if ($project_id !== '') {
        $entry = $store['projects'][$project_id] ?? ['verified' => 0, 'flagged' => 0];
        echo json_encode(['ok' => true, 'project_id' => $project_id, 'counts' => $entry]);
    } else {
        echo json_encode(['ok' => true, 'projects' => $store['projects'] ?? []]);
    }
    exit;
}

// POST: record a citizen verification vote or correction submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $action = trim($payload['action'] ?? 'vote');

    if ($action === 'correction') {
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

        if ($details === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Please provide verification details or official source link.']);
            exit;
        }

        $res = kp_update_audit_store($store_file, function(&$store) use ($name, $rep_name, $details, $source_url) {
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
        exit;
    }

    // Project ground audit vote
    $project_id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($payload['project_id'] ?? ''));
    $vote_type = ($payload['vote'] ?? '') === 'flag' ? 'flagged' : 'verified';

    if ($project_id === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid project ID']);
        exit;
    }

    if (!isset($_SESSION['voted_projects'])) {
        $_SESSION['voted_projects'] = [];
    }

    $already_voted = isset($_SESSION['voted_projects'][$project_id]);
    $res = kp_update_audit_store($store_file, function(&$store) use ($project_id, $vote_type, $already_voted) {
        if (!isset($store['projects'][$project_id])) {
            $store['projects'][$project_id] = ['verified' => 0, 'flagged' => 0];
        }
        if ($already_voted) {
            return ['dirty' => false, 'counts' => $store['projects'][$project_id]];
        }
        $store['projects'][$project_id][$vote_type]++;
        return ['dirty' => true, 'counts' => $store['projects'][$project_id]];
    });

    if ($res === null) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Could not save vote.']);
        exit;
    }

    if (!$already_voted) {
        $_SESSION['voted_projects'][$project_id] = $vote_type;
    }

    echo json_encode([
        'ok' => true,
        'already_voted' => $already_voted,
        'project_id' => $project_id,
        'counts' => $res['counts']
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);

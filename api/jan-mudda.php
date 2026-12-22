<?php
// api/jan-mudda.php - CSRF-Protected, Rate-Limited Constituency Issue ("Jan-Mudda") Submission & Upvote API
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/config.php';

$store_file = dirname(__DIR__) . '/data/jan_mudda.json';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $const = mb_strtolower(trim($_GET['const'] ?? ''));
    $all = kp_load_json_cached('data/jan_mudda.json');
    $approved = array_values(array_filter($all, function($it) use ($const) {
        if (($it['status'] ?? 'pending') !== 'approved') return false;
        if ($const !== '' && mb_strtolower($it['constituency'] ?? '') !== $const) return false;
        return true;
    }));
    usort($approved, fn($a, $b) => ($b['upvotes'] ?? 0) <=> ($a['upvotes'] ?? 0));
    echo json_encode(['ok' => true, 'issues' => array_slice($approved, 0, 10)], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!kp_rate_limit('jan_mudda', 12, 60)) {
        http_response_code(429);
        echo json_encode(['ok' => false, 'error' => 'Too many requests. Please wait a minute.']);
        exit;
    }

    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!kp_verify_csrf($csrf)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.']);
        exit;
    }

    $action = trim($_POST['action'] ?? 'submit');

    // Upvote an approved issue
    if ($action === 'upvote') {
        $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['id'] ?? ''));
        if ($id === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid issue ID.']);
            exit;
        }
        if (!isset($_SESSION['upvoted_issues'])) $_SESSION['upvoted_issues'] = [];
        if (isset($_SESSION['upvoted_issues'][$id])) {
            echo json_encode(['ok' => true, 'already_voted' => true]);
            exit;
        }

        $res = kp_atomic_json_update($store_file, [], function(&$items) use ($id) {
            foreach ($items as &$it) {
                if (($it['id'] ?? '') === $id && ($it['status'] ?? '') === 'approved') {
                    $it['upvotes'] = (int)($it['upvotes'] ?? 0) + 1;
                    return ['dirty' => true, 'upvotes' => $it['upvotes']];
                }
            }
            return ['dirty' => false, 'not_found' => true];
        });

        if ($res === null || !empty($res['not_found'])) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Issue not found.']);
            exit;
        }
        $_SESSION['upvoted_issues'][$id] = true;
        echo json_encode(['ok' => true, 'upvotes' => $res['upvotes']]);
        exit;
    }

    // Submit a new constituency issue (enters moderation queue as 'pending')
    $constituency = mb_substr(trim($_POST['constituency'] ?? ''), 0, 120);
    $state = mb_substr(trim($_POST['state'] ?? ''), 0, 60);
    $category = mb_substr(trim($_POST['category'] ?? 'Roads & Drainage'), 0, 60);
    $title = mb_substr(trim($_POST['title'] ?? ''), 0, 160);
    $details = mb_substr(trim($_POST['details'] ?? ''), 0, 800);

    if ($constituency === '' || $title === '' || $details === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Constituency, issue title, and details are required.']);
        exit;
    }

    $photo_path = '';
    if (!empty($_FILES['photo']['name'])) {
        $up = kp_save_verified_upload($_FILES['photo'], dirname(__DIR__) . '/uploads/issues');
        if (!$up['ok']) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $up['error']]);
            exit;
        }
        $photo_path = 'uploads/issues/' . $up['filename'];
    }

    $entry = [
        'id' => 'JM-' . time() . '-' . random_int(100, 999),
        'constituency' => $constituency,
        'state' => $state,
        'category' => $category,
        'title' => $title,
        'details' => $details,
        'photo' => $photo_path,
        'upvotes' => 1,
        'status' => 'pending', // Always moderated before public display
        'created_at' => date('c')
    ];

    $evicted_photos = [];
    $res = kp_atomic_json_update($store_file, [], function(&$items) use ($entry, &$evicted_photos) {
        if (count($items) >= 1000) {
            // Evict oldest unapproved/rejected items first so old approved issues are never dropped by spam
            $unapproved = [];
            $approved = [];
            foreach ($items as $it) {
                if (($it['status'] ?? '') === 'approved') $approved[] = $it;
                else $unapproved[] = $it;
            }
            while (count($approved) + count($unapproved) >= 1000) {
                if (!empty($unapproved)) {
                    $drop = array_shift($unapproved);
                } else {
                    $drop = array_shift($approved);
                }
                if (!empty($drop['photo'])) $evicted_photos[] = (string)$drop['photo'];
            }
            $items = array_merge($approved, $unapproved);
        }
        $items[] = $entry;
        return ['dirty' => true];
    });
    foreach ($evicted_photos as $ep) {
        $ep = ltrim($ep, '/\\');
        if ($ep !== '' && preg_match('#^uploads/issues/[a-zA-Z0-9._-]+$#', $ep)) {
            @unlink(dirname(__DIR__) . '/' . $ep);
        }
    }

    if ($res === null) {
        if ($photo_path !== '') {
            @unlink(dirname(__DIR__) . '/' . $photo_path);
        }
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Could not save issue report.']);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'message' => 'Submitted! Your local issue & proof have been queued for admin moderation before appearing publicly.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);

<?php
/**
 * scripts/auto_sync.php - Safe CLI-Only Auto-Sync for Know Politics (Hostinger Cron Ready)
 *
 * Usage:
 *   php scripts/auto_sync.php --source=prs [--dry-run] [--limit=20]
 *   php scripts/auto_sync.php --rebuild-shards [--dry-run]
 *   php scripts/auto_sync.php --sync-mysql [--dry-run]
 *
 * Hostinger Cron Example (Weekly Sunday 03:00 AM):
 *   0 3 * * 0 /usr/bin/php /home/USER/domains/knowpolitics.co.in/public_html/scripts/auto_sync.php --source=prs --rebuild-shards --sync-mysql
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('403 Forbidden — CLI execution only.');
}

$root = dirname(__DIR__);
require_once $root . '/config.php';
require_once $root . '/includes/db.php';

function kp_sync_atomic_write($path, $data) {
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) {
        return false;
    }
    $tmp = $path . '.tmp.' . getmypid();
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        @unlink($tmp);
        return false;
    }
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

function kp_fetch_https($url) {
    if (!preg_match('#^https://(prsindia\.org|www\.prsindia\.org)/#i', (string)$url)) {
        return ['ok' => false, 'error' => 'Disallowed host'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'cURL extension unavailable'];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_USERAGENT => 'KnowPolitics-CivicSync/1.0 (+https://knowpolitics.co.in)',
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    unset($ch);

    if ($body === false || $code !== 200) {
        return ['ok' => false, 'error' => "HTTP {$code}" . ($err ? " ({$err})" : '')];
    }
    if (stripos($body, 'cf-turnstile') !== false || stripos($body, 'g-recaptcha') !== false || stripos($body, 'captcha') !== false) {
        return ['ok' => false, 'error' => 'Blocked by anti-bot challenge'];
    }
    return ['ok' => true, 'body' => $body];
}

function kp_parse_prs_mp_html($html) {
    $clean = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', (string)$html);
    $clean = strip_tags(preg_replace('/<[^>]+>/', ' ', (string)$clean));
    $text = html_entity_decode($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/', ' ', $text);
    $out = [];
    // Detect layout order so value-first cards (e.g. "18 Debates 102 Questions") never steal adjacent counts
    $valueFirst = (bool)preg_match('/\b\d{1,3}\s*%\s*Attendance\b/i', $text);
    $patterns = $valueFirst ? [
        'attendance' => '/\b(\d{1,3})\s*%\s*Attendance\b/i',
        'debates'    => '/\b(\d{1,5})\s+Debates\b/i',
        'questions'  => '/\b(\d{1,5})\s+Questions\b/i',
        'bills'      => '/\b(\d{1,4})\s+Private\s+Member\s+Bills\b/i',
    ] : [
        'attendance' => '/\bAttendance\s*[:\-]?\s*(\d{1,3})\s*%/i',
        'debates'    => '/\bDebates\s*[:\-]?\s*(\d{1,5})\b/i',
        'questions'  => '/\bQuestions\s*[:\-]?\s*(\d{1,5})\b/i',
        'bills'      => '/\bPrivate\s+Member\s+Bills\s*[:\-]?\s*(\d{1,4})\b/i',
    ];
    foreach ($patterns as $field => $rx) {
        if (preg_match($rx, $text, $m)) {
            $val = (int)$m[1];
            if ($field === 'attendance' && ($val < 0 || $val > 100)) continue;
            $out[$field] = $val;
        }
    }
    return $out;
}

// Only auto-execute CLI runner when invoked directly (allows smoke tests to include parser helpers)
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {

$opts = getopt('', ['source:', 'rebuild-shards', 'sync-mysql', 'dry-run', 'limit:', 'help']);
if (isset($opts['help']) || (empty($opts['source']) && !isset($opts['rebuild-shards']) && !isset($opts['sync-mysql']))) {
    echo "Know Politics Auto-Sync (CLI)\n";
    echo "  --source=prs       Fetch latest 18th Lok Sabha MP metrics from prsindia.org\n";
    echo "  --rebuild-shards   Rebuild data/cache_pc/*.json O(1) shards\n";
    echo "  --sync-mysql       Push MP metrics into MySQL when DB_ENABLED=true\n";
    echo "  --dry-run          Validate without writing files or database\n";
    echo "  --limit=N          Optional max MPs to fetch during test runs\n";
    exit(0);
}

$dryRun = isset($opts['dry-run']);
$limit = isset($opts['limit']) ? max(1, (int)$opts['limit']) : 0;
$summary = ['started_at' => date('c'), 'dry_run' => $dryRun, 'actions' => []];

// 1. PRS Sync
if (($opts['source'] ?? '') === 'prs') {
    $mpsPath = $root . '/data/mps_all_india.json';
    $mps = json_decode((string)file_get_contents($mpsPath), true);
    if (!is_array($mps) || count($mps) < 500) {
        fwrite(STDERR, "ABORT: Invalid baseline mps_all_india.json\n");
        exit(1);
    }

    $checked = 0;
    $parsed = 0;
    $updated = 0;
    $blocked = 0;

    foreach ($mps as &$mp) {
        if (empty($mp['prs_url'])) continue;
        if ($limit > 0 && $checked >= $limit) break;
        $checked++;

        $res = kp_fetch_https($mp['prs_url']);
        if (!$res['ok']) {
            $blocked++;
            if ($blocked >= 10 && $parsed === 0) {
                fwrite(STDERR, "ABORT: Source unreachable or blocked ({$res['error']}). Existing data untouched.\n");
                exit(1);
            }
            usleep(200000);
            continue;
        }

        $fields = kp_parse_prs_mp_html($res['body']);
        if (!empty($fields)) {
            $parsed++;
            $changed = false;
            foreach (['attendance', 'questions', 'debates', 'bills'] as $k) {
                if (isset($fields[$k]) && ($mp[$k] ?? null) !== $fields[$k]) {
                    $mp[$k] = $fields[$k];
                    $changed = true;
                }
            }
            if ($changed) $updated++;
        }
        usleep(250000); // Polite 250ms delay between requests
    }
    unset($mp);

    $minRequired = ($limit > 0) ? max(1, (int)floor($limit * 0.5)) : 350;
    if ($parsed < $minRequired) {
        fwrite(STDERR, "ABORT: Only {$parsed}/{$checked} PRS profiles parsed (threshold {$minRequired}). Existing data untouched.\n");
        exit(1);
    }

    if (!$dryRun && $updated > 0) {
        $backupDir = $root . '/data/backups';
        if (!is_dir($backupDir)) {
            @mkdir($backupDir, 0755, true);
        }
        @copy($mpsPath, $backupDir . '/mps_all_india_' . date('Ymd_His') . '.json');
        $oldBackups = glob($backupDir . '/mps_all_india_*.json') ?: [];
        sort($oldBackups);
        while (count($oldBackups) > 5) {
            @unlink(array_shift($oldBackups));
        }

        if (!kp_sync_atomic_write($mpsPath, $mps)) {
            fwrite(STDERR, "ERROR: Failed to write {$mpsPath}\n");
            exit(1);
        }
    }
    $summary['actions']['prs'] = compact('checked', 'parsed', 'updated', 'blocked');
    echo "PRS Sync: checked={$checked}, parsed={$parsed}, updated={$updated}, dry_run=" . ($dryRun ? 'yes' : 'no') . "\n";
}

// 2. Rebuild O(1) Constituency Shards
if (isset($opts['rebuild-shards'])) {
    $qMap = json_decode((string)@file_get_contents($root . '/data/mp_questions.json'), true) ?: [];
    $mMap = json_decode((string)@file_get_contents($root . '/data/mplads_works.json'), true) ?: [];
    $hMap = json_decode((string)@file_get_contents($root . '/data/const_history.json'), true) ?: [];
    $aMap = json_decode((string)@file_get_contents($root . '/data/affidavit_details.json'), true) ?: [];
    $mps = json_decode((string)@file_get_contents($root . '/data/mps_all_india.json'), true) ?: [];

    $norm = function($map) {
        $out = [];
        foreach ($map as $k => $v) {
            $out[preg_replace('/[^a-z0-9]/', '', strtolower((string)$k))] = $v;
        }
        return $out;
    };
    $qn = $norm($qMap);
    $mn = $norm($mMap);
    $hn = $norm($hMap);

    $shardDir = $root . '/data/cache_pc';
    if (!$dryRun && !is_dir($shardDir)) {
        @mkdir($shardDir, 0755, true);
    }

    $built = 0;
    foreach ($mps as $mp) {
        $clean = kp_clean_const_key($mp['state'] ?? '', $mp['constituency_en'] ?? ($mp['constituency'] ?? ''));
        if ($clean === '') continue;
        $payload = [
            'questions' => $qn[$clean] ?? null,
            'mplads' => $mn[$clean] ?? null,
            'history' => $hn[$clean] ?? null,
            'affidavit' => (!empty($mp['myneta_url']) ? ($aMap[$mp['myneta_url']] ?? null) : null),
        ];
        if (!$dryRun) {
            kp_sync_atomic_write($shardDir . '/' . $clean . '.json', $payload);
        }
        $built++;
    }
    $summary['actions']['rebuild_shards'] = ['built' => $built];
    echo "Shards: built={$built}, dry_run=" . ($dryRun ? 'yes' : 'no') . "\n";
}

// 3. Optional MySQL Sync
if (isset($opts['sync-mysql'])) {
    $pdo = get_db_connection();
    if ($pdo === null) {
        echo "MySQL Sync: skipped (DB_ENABLED is false or MySQL unreachable)\n";
        $summary['actions']['sync_mysql'] = ['status' => 'skipped'];
    } else {
        $mps = json_decode((string)file_get_contents($root . '/data/mps_all_india.json'), true) ?: [];
        $stmt = $pdo->prepare(
            "UPDATE `mps` SET `attendance` = :att, `questions` = :q, `debates` = :d, `bills` = :b " .
            "WHERE `state` = :st AND `constituency_en` = :ce"
        );
        $rows = 0;
        if (!$dryRun) {
            $pdo->beginTransaction();
            try {
                foreach ($mps as $mp) {
                    $stmt->execute([
                        ':att' => $mp['attendance'] ?? null,
                        ':q' => $mp['questions'] ?? null,
                        ':d' => $mp['debates'] ?? null,
                        ':b' => $mp['bills'] ?? null,
                        ':st' => $mp['state'] ?? '',
                        ':ce' => $mp['constituency_en'] ?? ($mp['constituency'] ?? ''),
                    ]);
                    $rows += $stmt->rowCount();
                }
                $pdo->commit();
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                fwrite(STDERR, "ERROR: MySQL sync rolled back: " . $e->getMessage() . "\n");
                exit(1);
            }
        }
        $summary['actions']['sync_mysql'] = ['status' => 'ok', 'updated_rows' => $rows];
        echo "MySQL Sync: updated_rows={$rows}, dry_run=" . ($dryRun ? 'yes' : 'no') . "\n";
    }
}

$summary['finished_at'] = date('c');
if (!$dryRun) {
    $logPath = $root . '/data/sync_log.json';
    $history = json_decode((string)@file_get_contents($logPath), true);
    if (!is_array($history) || isset($history['started_at'])) {
        $history = [];
    }
    $history[] = $summary;
    if (count($history) > 20) {
        $history = array_slice($history, -20);
    }
    kp_sync_atomic_write($logPath, $history);
}
}

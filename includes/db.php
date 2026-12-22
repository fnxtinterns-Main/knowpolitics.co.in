<?php
// includes/db.php - Fast, Secure MySQL + In-Memory Cached JSON Fallback Layer

define('DB_ENABLED', filter_var(getenv('DB_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN));
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'knowpolitics');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

function get_db_connection() {
    static $pdo = null;
    static $attempted = false;

    if (!DB_ENABLED) {
        return null;
    }

    if ($attempted) {
        return $pdo;
    }
    $attempted = true;

    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 2,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        $pdo = null;
        return null;
    }
}

function kp_load_json_cached($relative_path) {
    static $cache = [];
    if (isset($cache[$relative_path])) {
        return $cache[$relative_path];
    }
    $full_path = dirname(__DIR__) . '/' . ltrim($relative_path, '/');
    if (!file_exists($full_path)) {
        $cache[$relative_path] = [];
        return [];
    }
    $decoded = json_decode(file_get_contents($full_path), true);
    $cache[$relative_path] = is_array($decoded) ? $decoded : [];
    return $cache[$relative_path];
}

/**
 * Lightweight Devanagari -> Roman transliteration + phonetic normalizer
 * so queries like "chirag", "purnea", "hemant", "ranchi" match Hindi records.
 */
function kp_transliterate_hi_to_en($text) {
    static $map = [
        'अ'=>'a','आ'=>'aa','इ'=>'i','ई'=>'ee','उ'=>'u','ऊ'=>'oo','ऋ'=>'ri','ए'=>'e','ऐ'=>'ai','ओ'=>'o','औ'=>'au',
        'क'=>'k','ख'=>'kh','ग'=>'g','घ'=>'gh','ङ'=>'n','च'=>'ch','छ'=>'chh','ज'=>'j','झ'=>'jh','ञ'=>'n',
        'ट'=>'t','ठ'=>'th','ड'=>'d','ढ'=>'dh','ण'=>'n','त'=>'t','थ'=>'th','द'=>'d','ध'=>'dh','न'=>'n',
        'प'=>'p','फ'=>'ph','ब'=>'b','भ'=>'bh','म'=>'m','य'=>'y','र'=>'r','ल'=>'l','व'=>'v','श'=>'sh','ष'=>'sh','स'=>'s','ह'=>'h',
        'क्ष'=>'ksh','त्र'=>'tr','ज्ञ'=>'gy','ड़'=>'r','ढ़'=>'rh',
        'ा'=>'a','ि'=>'i','ी'=>'i','ु'=>'u','ू'=>'u','े'=>'e','ै'=>'ai','ो'=>'o','ौ'=>'au','ृ'=>'ri',
        'ं'=>'n','ँ'=>'n','ः'=>'h','्'=>'','़'=>''
    ];
    $out = strtr((string)$text, $map);
    $out = strtolower($out);
    $out = str_replace(['aa','ee','oo','ph','v'], ['a','i','u','f','w'], $out);
    return preg_replace('/[^a-z0-9\s]/', '', $out);
}

function kp_fuzzy_match_record($m, $q) {
    $q_low = mb_strtolower($q);
    $fields = [
        $m['name'] ?? '',
        $m['name_en'] ?? '',
        $m['constituency'] ?? '',
        $m['constituency_en'] ?? '',
        $m['party'] ?? '',
        $m['state'] ?? '',
        $m['district'] ?? '',
    ];
    foreach ($fields as $f) {
        if ($f !== '' && mb_strpos(mb_strtolower($f), $q_low) !== false) {
            return true;
        }
    }
    // Phonetic / Hinglish transliteration fallback
    $q_phon = str_replace(['aa','ee','oo','ph','v'], ['a','i','u','f','w'], preg_replace('/[^a-z0-9\s]/', '', strtolower($q)));
    if (strlen($q_phon) >= 3) {
        foreach ($fields as $f) {
            if ($f !== '' && strpos(kp_transliterate_hi_to_en($f), $q_phon) !== false) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Shared MySQL + Cached JSON loader for MPs and MLAs.
 */
function kp_fetch_reps($table, $json_path, $json_col, $state_filter = 'all', $search_query = '', $limit = 0, $json_source = 'Verified JSON Cache') {
    $pdo = ($table !== null) ? get_db_connection() : null;

    if ($pdo !== null) {
        try {
            $sql = "SELECT * FROM `{$table}` WHERE 1=1";
            $params = [];

            if ($state_filter !== 'all') {
                $resolved_state = kp_resolve_state_name($state_filter);
                $sql .= " AND (LOWER(`state`) = :st_name OR LOWER(REPLACE(`state`, ' ', '-')) = :st_slug)";
                $params[':st_name'] = strtolower($resolved_state);
                $params[':st_slug'] = kp_normalize_state_slug($state_filter);
            }

            $sql .= " ORDER BY `state` ASC, `constituency_no` ASC";
            if ($search_query === '' && $limit > 0) {
                $sql .= " LIMIT " . (int)$limit;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
            if ($search_query !== '') {
                $rows = array_values(array_filter($rows, fn($r) => kp_fuzzy_match_record($r, $search_query)));
                if ($limit > 0) {
                    $rows = array_slice($rows, 0, (int)$limit);
                }
            }
            foreach ($rows as &$r) {
                if (!empty($r[$json_col]) && is_string($r[$json_col])) {
                    $r[$json_col] = json_decode($r[$json_col], true);
                }
            }
            unset($r);
            return [
                'source' => 'MySQL Database',
                'data' => $rows
            ];
        } catch (PDOException $e) {
            // Fallback to JSON
        }
    }

    $all = kp_load_json_cached($json_path);
    $sf = strtolower(trim($state_filter));
    $sf_slug = kp_normalize_state_slug($state_filter);
    $out = [];

    foreach ($all as $m) {
        if ($state_filter !== 'all') {
            $ms = strtolower($m['state'] ?? '');
            $ms_slug = kp_normalize_state_slug($m['state'] ?? '');
            if ($ms !== $sf && $ms_slug !== $sf_slug) continue;
        }
        if ($search_query !== '' && !kp_fuzzy_match_record($m, $search_query)) {
            continue;
        }
        $out[] = $m;
        if ($limit > 0 && count($out) >= $limit) break;
    }

    return [
        'source' => $json_source,
        'data' => $out
    ];
}

/**
 * Fetch MLAs with optional filters and optional early-stop limit (from MySQL if active, otherwise cached JSON)
 */
function get_mlas($state_filter = 'all', $search_query = '', $limit = 0) {
    return kp_fetch_reps('mlas', 'data/mlas_all.json', 'election_result', $state_filter, $search_query, $limit);
}

/**
 * Fetch MPs with optional filters and optional early-stop limit (from MySQL if active, otherwise cached JSON)
 */
function get_mps($state_filter = 'all', $search_query = '', $limit = 0) {
    return kp_fetch_reps('mps', 'data/mps_all_india.json', 'election_2024', $state_filter, $search_query, $limit);
}

/**
 * Fetch Rajya Sabha MPs with optional state/nominated filter and search query
 */
function get_rs_mps($state_filter = 'all', $search_query = '', $limit = 0) {
    return kp_fetch_reps('rs_mps', 'data/rs_all_india.json', 'election_2024', $state_filter, $search_query, $limit, 'Rajya Sabha Secretariat Cache');
}

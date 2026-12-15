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
 * Fetch MLAs with optional filters (from MySQL if active, otherwise cached JSON)
 */
function get_mlas($state_filter = 'all', $search_query = '') {
    $pdo = get_db_connection();

    if ($pdo !== null) {
        try {
            $sql = "SELECT * FROM `mlas` WHERE 1=1";
            $params = [];

            if ($state_filter !== 'all') {
                $sql .= " AND (LOWER(`state`) = :st OR LOWER(REPLACE(`state`, ' ', '-')) = :st)";
                $params[':st'] = strtolower(trim($state_filter));
            }

            if ($search_query !== '') {
                $sql .= " AND (`name` LIKE :q OR `constituency` LIKE :q OR `constituency_en` LIKE :q OR `party` LIKE :q OR `state` LIKE :q)";
                $params[':q'] = '%' . $search_query . '%';
            }

            $sql .= " ORDER BY `state` ASC, `constituency_no` ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return [
                'source' => 'MySQL Database',
                'data' => $stmt->fetchAll()
            ];
        } catch (PDOException $e) {
            // Fallback to JSON
        }
    }

    $all = kp_load_json_cached('data/mlas_all.json');

    $filtered = array_filter($all, function($m) use ($state_filter, $search_query) {
        if ($state_filter !== 'all') {
            $sf = strtolower(trim($state_filter));
            $ms = strtolower($m['state'] ?? '');
            $ms_slug = strtolower(str_replace(' ', '-', $m['state'] ?? ''));
            if ($ms !== $sf && $ms_slug !== $sf) return false;
        }

        if ($search_query !== '') {
            $q = mb_strtolower($search_query);
            $name_m = mb_strpos(mb_strtolower($m['name'] ?? ''), $q) !== false;
            $const_m = mb_strpos(mb_strtolower($m['constituency'] ?? ''), $q) !== false;
            $const_en_m = mb_strpos(mb_strtolower($m['constituency_en'] ?? ''), $q) !== false;
            $party_m = mb_strpos(mb_strtolower($m['party'] ?? ''), $q) !== false;
            $state_m = mb_strpos(mb_strtolower($m['state'] ?? ''), $q) !== false;
            return $name_m || $const_m || $const_en_m || $party_m || $state_m;
        }

        return true;
    });

    return [
        'source' => 'Verified JSON Cache',
        'data' => array_values($filtered)
    ];
}

/**
 * Fetch MPs with optional filters (from MySQL if active, otherwise cached JSON)
 */
function get_mps($state_filter = 'all', $search_query = '') {
    $pdo = get_db_connection();

    if ($pdo !== null) {
        try {
            $sql = "SELECT * FROM `mps` WHERE 1=1";
            $params = [];

            if ($state_filter !== 'all') {
                $sql .= " AND (LOWER(`state`) = :st OR LOWER(REPLACE(`state`, ' ', '-')) = :st)";
                $params[':st'] = strtolower($state_filter);
            }

            if ($search_query !== '') {
                $sql .= " AND (`name` LIKE :q OR `constituency` LIKE :q OR `constituency_en` LIKE :q OR `party` LIKE :q OR `state` LIKE :q)";
                $params[':q'] = '%' . $search_query . '%';
            }

            $sql .= " ORDER BY `state` ASC, `constituency_no` ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return [
                'source' => 'MySQL Database',
                'data' => $stmt->fetchAll()
            ];
        } catch (PDOException $e) {
            // Fallback to JSON
        }
    }

    $all = kp_load_json_cached('data/mps_all_india.json');

    $filtered = array_filter($all, function($m) use ($state_filter, $search_query) {
        if ($state_filter !== 'all') {
            $sf = strtolower($state_filter);
            $ms = strtolower($m['state'] ?? '');
            $ms_slug = strtolower(str_replace(' ', '-', $m['state'] ?? ''));
            if ($ms !== $sf && $ms_slug !== $sf) return false;
        }

        if ($search_query !== '') {
            $q = mb_strtolower($search_query);
            $name_m = mb_strpos(mb_strtolower($m['name'] ?? ''), $q) !== false;
            $const_m = mb_strpos(mb_strtolower($m['constituency'] ?? ''), $q) !== false;
            $const_en_m = mb_strpos(mb_strtolower($m['constituency_en'] ?? ''), $q) !== false;
            $party_m = mb_strpos(mb_strtolower($m['party'] ?? ''), $q) !== false;
            $state_m = mb_strpos(mb_strtolower($m['state'] ?? ''), $q) !== false;
            return $name_m || $const_m || $const_en_m || $party_m || $state_m;
        }

        return true;
    });

    return [
        'source' => 'Verified JSON Cache',
        'data' => array_values($filtered)
    ];
}

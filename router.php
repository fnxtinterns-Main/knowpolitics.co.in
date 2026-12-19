<?php
// router.php - Local PHP Development Server Routing for Short URLs & APIs

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = preg_replace('#/+#', '/', (string)$uri);
$file = __DIR__ . $uri;

// 0. Block direct access to sensitive files, SQL dumps, raw MP/MLA JSONs, citizen stores, includes, router, tests, and any PHP inside uploads/
if (preg_match('#^/(\.env|\.ht|\.git|tests/|includes/|scripts/|router\.php|database/.*\.sql|data/backups/|data/mps_all_india\.json|data/mlas_all\.json|data/rs_all_india\.json|data/citizen_audits\.json|data/jan_mudda\.json|data/sync_log\.json|data/.*\.php|uploads/.*\.php)#i', $uri) || preg_match('#/(\.ht|\.env)#i', $uri)) {
    http_response_code(403);
    echo '403 Forbidden';
    exit;
}

// 0.5 Dynamic XML Sitemap
if ($uri === '/sitemap.xml') {
    require __DIR__ . '/sitemap.php';
    exit;
}

// 1. Static file requests (css, js, images, json, csv, sql, etc.)
if ($uri !== '/' && file_exists($file) && !is_dir($file)) {
    // Allow PHP files inside /api/ to execute normally
    if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
        require $file;
        exit;
    }
    return false;
}

// 2. API extensionless routes: /api/search, /api/pincode
if (preg_match('#^/api/([a-zA-Z0-9_-]+)/?$#', $uri, $m)) {
    $api_file = __DIR__ . '/api/' . $m[1] . '.php';
    if (file_exists($api_file)) {
        require $api_file;
        exit;
    }
}

// 3. Short routes with slug: /states/bihar, /state/bihar, /mla/bihar, /mp/bihar
if (preg_match('#^/states?/([a-zA-Z0-9_-]+)/?$#', $uri, $m)) {
    $_GET['state'] = $m[1];
    require __DIR__ . '/states.php';
    exit;
}

if (preg_match('#^/mla/([a-zA-Z0-9_-]+)/?$#', $uri, $m)) {
    $_GET['state'] = $m[1];
    require __DIR__ . '/mla.php';
    exit;
}

if (preg_match('#^/mp/([a-zA-Z0-9_-]+)/?$#', $uri, $m)) {
    $_GET['state'] = $m[1];
    require __DIR__ . '/mp.php';
    exit;
}

if (preg_match('#^/rajya-sabha/([a-zA-Z0-9_-]+)/?$#', $uri, $m)) {
    $_GET['state'] = $m[1];
    require __DIR__ . '/rajya-sabha.php';
    exit;
}

// 4. Short extensionless routes: /states, /mla, /mp, /compare, /analytics, /report-card, /search, /methodology, /about, /contact
$trimmed_uri = trim($uri, '/');
if ($trimmed_uri !== '') {
    $php_file = __DIR__ . '/' . $trimmed_uri . '.php';
    if (file_exists($php_file)) {
        require $php_file;
        exit;
    }
    // Unknown route -> clean 404 page
    require __DIR__ . '/404.php';
    exit;
}

// 5. Default homepage
require __DIR__ . '/index.php';

<?php
// config.php - Environment Loader, Configuration & Language Handler

// Load .env file if present
$env_file = __DIR__ . '/.env';
if (file_exists($env_file) && is_readable($env_file)) {
    foreach (file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
            continue;
        }
        list($k, $v) = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v, " \t\n\r\0\x0B\"'");
        if ($k !== '' && getenv($k) === false) {
            putenv("{$k}={$v}");
            $_ENV[$k] = $v;
        }
    }
}

if (session_status() === PHP_SESSION_NONE) {
    $session_dir = sys_get_temp_dir();
    if (is_dir($session_dir) && is_writable($session_dir)) {
        @session_save_path($session_dir);
    }
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    @session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $is_https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    @ini_set('session.use_strict_mode', '1');
    @session_start();
}

// Handle language selection
if (isset($_GET['lang'])) {
    $requested_lang = strtolower(trim($_GET['lang']));
    if (in_array($requested_lang, ['hi', 'en'], true)) {
        $_SESSION['lang'] = $requested_lang;
    }
}

// Default language: English as primary, Hindi when toggled
$current_lang = $_SESSION['lang'] ?? 'en';

// Load translation dictionaries
$lang_file = __DIR__ . "/lang/{$current_lang}.php";
$translations = file_exists($lang_file) ? require $lang_file : require __DIR__ . "/lang/en.php";

// Helper translation function
function __t($key, $default = '') {
    global $translations;
    return $translations[$key] ?? ($default ?: $key);
}

// Security & shared helper utilities
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/helpers.php';
if (!defined('KP_EMBED_MODE')) {
    kp_send_security_headers(false);
}

// App metadata
define('APP_NAME', 'KNOW POLITICS');
define('APP_TAGLINE_HI', 'भारतीय लोकतंत्र के प्रति जन-जागरूकता');
define('APP_TAGLINE_EN', 'Educating Everyone About Indian Democracy');
define('BASE_URL', '');

if (strtolower((string)(getenv('APP_ENV') ?: 'local')) === 'production') {
    @ini_set('display_errors', '0');
    @ini_set('log_errors', '1');
}

<?php
// includes/security.php - Centralized Security Hardening: Headers, CSRF, Rate Limiting & Safe Uploads

/**
 * Send strict HTTP security headers (safe for both Apache & PHP built-in server)
 */
function kp_send_security_headers($allow_framing = false) {
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(self), microphone=(self), camera=()');
    if (!$allow_framing) {
        header('X-Frame-Options: SAMEORIGIN');
    }
    $frame_ancestors = $allow_framing ? '*' : "'self'";
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
        "font-src 'self' https://fonts.gstatic.com data:; " .
        "img-src 'self' data: https:; " .
        "connect-src 'self' https://nominatim.openstreetmap.org; " .
        "frame-ancestors {$frame_ancestors}; " .
        "base-uri 'self'; form-action 'self';"
    );
}

/**
 * Generate or retrieve per-session CSRF token
 */
function kp_csrf_token() {
    if (empty($_SESSION['kp_csrf_token'])) {
        $_SESSION['kp_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['kp_csrf_token'];
}

/**
 * Verify CSRF token using constant-time comparison
 */
function kp_verify_csrf($token) {
    $expected = $_SESSION['kp_csrf_token'] ?? '';
    if ($expected === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($expected, $token);
}

/**
 * Atomic file-backed sliding-window rate limiter (IP + bucket)
 */
function kp_rate_limit($bucket, $max_requests = 20, $window_seconds = 60) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    if (filter_var(getenv('TRUSTED_PROXY') ?: 'false', FILTER_VALIDATE_BOOLEAN) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $fwd = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($fwd, FILTER_VALIDATE_IP)) {
            $ip = $fwd;
        }
    }
    // Key strictly on bucket + client IP so dropping session cookies never resets limits
    $key = hash('sha256', $bucket . '|' . $ip);
    $now = time();

    if (function_exists('apcu_enabled') && apcu_enabled()) {
        $apcuKey = 'kp_rl_' . substr(md5(__DIR__), 0, 8) . '_' . $key;
        $hits = apcu_fetch($apcuKey, $ok);
        $hits = is_array($hits) ? array_values(array_filter($hits, fn($t) => ($now - $t) < $window_seconds)) : [];
        if (count($hits) >= $max_requests) {
            return false;
        }
        $hits[] = $now;
        apcu_store($apcuKey, $hits, $window_seconds);
        return true;
    }

    // Per-key temp file avoids global lock contention across unrelated IPs/endpoints
    $rl_prefix = sys_get_temp_dir() . '/kp_rl_' . substr(md5(__DIR__), 0, 8) . '_';
    if (random_int(1, 50) === 1) {
        $stale_cutoff = $now - max(3600, $window_seconds * 2);
        foreach ((glob($rl_prefix . '*.json') ?: []) as $stale_file) {
            if (@filemtime($stale_file) < $stale_cutoff) {
                @unlink($stale_file);
            }
        }
    }
    $rl_file = $rl_prefix . substr($key, 0, 24) . '.json';
    $fp = @fopen($rl_file, 'c+');
    if (!$fp) {
        return true; // Fail open only if temp dir is unwritable
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return true;
    }

    $size = filesize($rl_file);
    $raw = $size > 0 ? fread($fp, $size) : '';
    $decoded = json_decode($raw, true);
    $hits = is_array($decoded) ? array_values(array_filter($decoded, fn($t) => ($now - $t) < $window_seconds)) : [];

    if (count($hits) >= $max_requests) {
        flock($fp, LOCK_UN);
        fclose($fp);
        return false;
    }

    $hits[] = $now;
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($hits));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

/**
 * Validate and securely store an uploaded citizen proof image (max 2MB, real MIME check, randomized name)
 */
function kp_save_verified_upload($file_info, $dest_dir) {
    if (!isset($file_info['error']) || $file_info['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed.'];
    }
    if (($file_info['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Image must be 2 MB or smaller.'];
    }
    $tmp = $file_info['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Invalid upload source.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, or WEBP images are allowed.'];
    }

    // Verify actual image dimensions (blocks fake MIME polyglots)
    $img_info = @getimagesize($tmp);
    if ($img_info === false || ($img_info[0] ?? 0) < 20 || ($img_info[1] ?? 0) < 20) {
        return ['ok' => false, 'error' => 'Uploaded file is not a valid image.'];
    }

    if (!is_dir($dest_dir)) {
        mkdir($dest_dir, 0755, true);
    }

    $ext = $allowed[$mime];
    $safe_name = 'issue_' . bin2hex(random_bytes(12)) . '.' . $ext;
    $target = rtrim($dest_dir, '/\\') . DIRECTORY_SEPARATOR . $safe_name;

    // Re-encode via GD if available to strip EXIF GPS/metadata and neutralize payloads
    $reencoded = false;
    if (function_exists('imagecreatefromstring')) {
        $raw_bytes = file_get_contents($tmp);
        $im = @imagecreatefromstring($raw_bytes);
        if ($im !== false) {
            if ($ext === 'jpg') $reencoded = imagejpeg($im, $target, 85);
            elseif ($ext === 'png') $reencoded = imagepng($im, $target, 6);
            elseif ($ext === 'webp' && function_exists('imagewebp')) $reencoded = imagewebp($im, $target, 85);
            imagedestroy($im);
        }
    }

    if (!$reencoded && !move_uploaded_file($tmp, $target)) {
        return ['ok' => false, 'error' => 'Could not save uploaded image.'];
    }

    return ['ok' => true, 'filename' => $safe_name];
}

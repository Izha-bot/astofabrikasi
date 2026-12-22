<?php
/**
 * ASTO FABRIKASI - Centralized Bootstrap & Security Initialization
 * Digunakan oleh index.php serta endpoint standalone (PDF/Excel).
 */

if (!defined('APP_ACCESS')) {
    define('APP_ACCESS', true);
}

date_default_timezone_set('Asia/Jakarta');

if (!function_exists('asto_is_https')) {
    function asto_is_https(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['REQUEST_SCHEME']) && strtolower((string) $_SERVER['REQUEST_SCHEME']) === 'https') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && str_contains(strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']), 'https')) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
            return true;
        }
        if (!empty($_SERVER['HTTP_FRONT_END_HTTPS']) && strtolower((string) $_SERVER['HTTP_FRONT_END_HTTPS']) === 'on') {
            return true;
        }
        if (!empty($_SERVER['HTTP_CF_VISITOR']) && str_contains(strtolower((string) $_SERVER['HTTP_CF_VISITOR']), '"https"')) {
            return true;
        }
        return false;
    }
}

if (!function_exists('get_base_url')) {
    function get_base_url(): string
    {
        $protocol = asto_is_https() ? 'https://' : 'http://';
        $domainName = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
        $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $path = rtrim(str_replace('\\', '/', $scriptDir), '/');
        if ($path === '.' || $path === '/') {
            $path = '';
        }
        return $protocol . $domainName . $path;
    }
}

if (!defined('BASEURL')) {
    define('BASEURL', get_base_url());
}
if (!defined('ASSETS')) {
    define('ASSETS', BASEURL . '/assets');
}

// Konfigurasi Session Aman
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => asto_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

// Idle Timeout Session (2 jam)
if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) {
    $now = time();
    $idleLimit = 7200;
    if (isset($_SESSION['last_activity']) && ($now - (int) $_SESSION['last_activity']) > $idleLimit) {
        session_unset();
        session_destroy();
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $_SESSION['flash'] = [
            'message' => 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan masuk kembali.',
            'type'    => 'warning',
        ];
    } else {
        $_SESSION['last_activity'] = $now;
    }
}

// Security Headers (hanya jika header belum dikirim)
if (!headers_sent() && PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com https://fonts.gstatic.com https://code.jquery.com https://unpkg.com; img-src 'self' data: blob:; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://code.jquery.com https://unpkg.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com https://unpkg.com; font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com data:");
}

// Autoloader terpusat untuk core, helpers, dan models
spl_autoload_register(function ($class) {
    $cleanClass = str_replace(['..', '\\', '/'], '', $class);
    $baseDir = dirname(__DIR__, 2);
    foreach (['app/core/', 'app/helpers/', 'app/models/'] as $dir) {
        $file = $baseDir . '/' . $dir . $cleanClass . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

<?php
/**
 * ASTO FABRIKASI - Centralized Database Configuration
 *
 * File ini mengatur konfigurasi terpusat dan koneksi database MySQLi
 * untuk seluruh sistem (modul, model, controller, dan query aplikasi).
 */

if (!defined('APP_ACCESS') && !defined('BASEURL') && !defined('DB_ACCESS')) {
    http_response_code(403);
    exit('Akses langsung ke file konfigurasi tidak diizinkan.');
}

defined('DB_HOST') or define('DB_HOST', getenv('ASTO_DB_HOST') ?: '127.0.0.1');
defined('DB_USER') or define('DB_USER', getenv('ASTO_DB_USER') ?: 'astofabr_myfabrication');
defined('DB_PASS') or define('DB_PASS', getenv('ASTO_DB_PASS') !== false ? getenv('ASTO_DB_PASS') : 'astofabrikasi123');
defined('DB_NAME') or define('DB_NAME', getenv('ASTO_DB_NAME') ?: 'astofabr_fabrikasi');
defined('DB_PORT') or define('DB_PORT', (int) (getenv('ASTO_DB_PORT') ?: 3306));
defined('DB_CHARSET') or define('DB_CHARSET', 'utf8mb4');

/**
 * Menentukan apakah aplikasi berjalan di lingkungan lokal (Laragon/CLI).
 */
function is_local_environment(): bool
{
    if (PHP_SAPI === 'cli') {
        return true;
    }

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
    $host = explode(':', $host)[0];

    return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
        || str_ends_with($host, '.test')
        || str_ends_with($host, '.local');
}

/**
 * Mendapatkan koneksi tunggal / reusable PHP MySQLi terpusat.
 */
function get_db_connection(): mysqli
{
    static $connection = null;

    if ($connection instanceof mysqli) {
        try {
            if (@$connection->ping()) {
                return $connection;
            }
        } catch (\Throwable $e) {
            $connection = null;
        }
    }

    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

    // Fallback otomatis untuk pengembangan lokal Laragon jika kredensial produksi tidak tersedia
    if ($conn->connect_error && is_local_environment() && getenv('ASTO_DB_NAME') === false) {
        $localConn = @new mysqli('127.0.0.1', 'root', '', 'astofabr_fabrikasi_db', DB_PORT);
        if (!$localConn->connect_error) {
            $conn = $localConn;
        }
    }

    if ($conn->connect_error) {
        error_log('Asto Fabrikasi MySQLi connection error: [' . $conn->connect_errno . '] ' . $conn->connect_error);
        http_response_code(503);
        die('Layanan database sedang tidak tersedia. Silakan hubungi administrator.');
    }

    $conn->set_charset(DB_CHARSET);
    try {
        @$conn->query("SET time_zone = '+07:00'");
    } catch (\Throwable $e) {
        // Biarkan timezone default server jika hosting membatasi SET time_zone
    }
    $connection = $conn;
    return $connection;
}

<?php
class Security
{
    public static function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }

    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::e(self::token()) . '">';
    }

    public static function validate($token): bool
    {
        return is_string($token)
            && !empty($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function validateRequest(): bool
    {
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if ($token === null && function_exists('getallheaders')) {
            foreach (getallheaders() as $key => $val) {
                if (strcasecmp((string) $key, 'X-CSRF-TOKEN') === 0) {
                    $token = $val;
                    break;
                }
            }
        }
        return self::validate($token);
    }

    /**
     * Validasi dan simpan file gambar secara aman.
     */
    public static function storeImage($file, string $uploadDir, ?string &$error = null, int $maxSize = 5242880): ?string
    {
        $error = null;
        $allowedDirs = ['uploads', 'uploads/requests', 'uploads/results', 'uploads/news', 'assets/img/welders'];
        $relativeDir = trim(str_replace(['..', '\\'], ['', '/'], $uploadDir), '/');

        if (!in_array($relativeDir, $allowedDirs, true)) {
            $error = 'Direktori upload tidak diizinkan.';
            return null;
        }

        if (!is_array($file)) {
            $error = 'Berkas tidak ditemukan.';
            return null;
        }

        $uploadErr = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($uploadErr !== UPLOAD_ERR_OK) {
            if ($uploadErr === UPLOAD_ERR_INI_SIZE || $uploadErr === UPLOAD_ERR_FORM_SIZE) {
                $error = 'Ukuran berkas melebihi batas maksimal (5 MB).';
            } elseif ($uploadErr !== UPLOAD_ERR_NO_FILE) {
                $error = 'Terjadi kesalahan saat mengunggah berkas.';
            }
            return null;
        }

        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxSize) {
            $error = 'Ukuran gambar maksimal ' . round($maxSize / 1048576, 1) . ' MB.';
            return null;
        }

        $tmpName = $file['tmp_name'] ?? '';
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            $error = 'Sumber unggahan tidak valid.';
            return null;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
        ];
        if (!isset($extensions[$mime]) || @getimagesize($tmpName) === false) {
            $error = 'Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WEBP yang valid.';
            return null;
        }

        $projectRoot = dirname(__DIR__, 2);
        $targetDir = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
            $error = 'Gagal menyiapkan folder penyimpanan.';
            return null;
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $destination = $targetDir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($tmpName, $destination)) {
            $error = 'Gagal menyimpan berkas ke server.';
            return null;
        }

        return $relativeDir . '/' . $filename;
    }

    /**
     * Menghapus file upload lama secara aman tanpa risiko path traversal.
     */
    public static function deleteFile(?string $relativePath): bool
    {
        if (empty($relativePath)) {
            return false;
        }

        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
        if (
            !str_starts_with($clean, 'uploads/')
            && !str_starts_with($clean, 'assets/img/welders/')
        ) {
            return false;
        }

        $projectRoot = realpath(dirname(__DIR__, 2));
        $target = realpath($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean));
        if ($target === false || !str_starts_with($target, $projectRoot)) {
            return false;
        }

        return is_file($target) ? @unlink($target) : false;
    }

    public static function allowedStatuses(): array
    {
        return ['Draft', 'Diajukan', 'Diverifikasi', 'Ditugaskan', 'Dalam Proses', 'Selesai', 'Ditutup'];
    }

    public static function isValidStatus($status): bool
    {
        return in_array($status, self::allowedStatuses(), true);
    }

    public static function normalizeStatus($status): ?string
    {
        $aliases = [
            'Open'     => 'Diajukan',
            'Pending'  => 'Diajukan',
            'Progress' => 'Dalam Proses',
            'Approved' => 'Selesai',
        ];
        $status = $aliases[$status] ?? $status;

        return self::isValidStatus($status) ? $status : null;
    }

    public static function imageUrl($path): string
    {
        if (empty($path)) {
            return '';
        }

        return rtrim(BASEURL, '/') . '/' . ltrim(str_replace('\\', '/', (string) $path), '/');
    }

    public static function hasLocalImage($path): bool
    {
        if (empty($path)) {
            return false;
        }
        $clean = ltrim(str_replace(['..', '\\'], ['', '/'], (string) $path), '/');
        if ($clean === '') {
            return false;
        }
        $projectRoot = realpath(dirname(__DIR__, 2));
        $fullPath = realpath($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean));
        if ($projectRoot === false || $fullPath === false || !str_starts_with($fullPath, $projectRoot)) {
            return false;
        }
        return is_file($fullPath);
    }

    /**
     * Mengambil daftar kolom aktual dari sebuah tabel MySQL (di-cache per request).
     * Berguna di hosting ketika DB user tidak memiliki hak ALTER TABLE atau migrasi belum dijalankan.
     */
    public static function getTableColumns(mysqli $conn, string $table, bool $refresh = false): array
    {
        static $cache = [];
        $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        if ($safeTable === '') {
            return [];
        }
        if (!$refresh && isset($cache[$safeTable])) {
            return $cache[$safeTable];
        }

        $cols = [];
        try {
            $res = @$conn->query("SHOW COLUMNS FROM `{$safeTable}`");
            if ($res instanceof mysqli_result) {
                while ($row = $res->fetch_assoc()) {
                    if (!empty($row['Field'])) {
                        $cols[(string) $row['Field']] = true;
                    }
                }
                $res->free();
            }
        } catch (\Throwable $e) {
            error_log("getTableColumns({$safeTable}) warning: " . $e->getMessage());
        }

        $cache[$safeTable] = $cols;
        return $cols;
    }

    public static function getRequestColumns(mysqli $conn, bool $refresh = false): array
    {
        return self::getTableColumns($conn, 'fabrication_request', $refresh);
    }

    public static function ensureRequestImageColumns(mysqli $conn): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            $cols = self::getRequestColumns($conn);
            if (!empty($cols) && !isset($cols['result_photo'])) {
                if (@$conn->query("ALTER TABLE `fabrication_request` ADD COLUMN `result_photo` VARCHAR(255) NULL AFTER `photo`")) {
                    self::getRequestColumns($conn, true);
                }
            }
        } catch (\Throwable $e) {
            error_log('ensureRequestImageColumns warning: ' . $e->getMessage());
        }
    }

    public static function ensureRequestTimestampColumns(mysqli $conn): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $addedAny = false;
        $definitions = [
            'updated_at' => "ALTER TABLE `fabrication_request` ADD COLUMN `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`",
            'started_at' => "ALTER TABLE `fabrication_request` ADD COLUMN `started_at` DATETIME NULL AFTER `assigned_at`",
            'status_updated_at' => "ALTER TABLE `fabrication_request` ADD COLUMN `status_updated_at` DATETIME NULL AFTER `close_date`",
        ];

        try {
            $cols = self::getRequestColumns($conn);
            if (empty($cols)) {
                return;
            }
            foreach ($definitions as $col => $alterSql) {
                if (!isset($cols[$col])) {
                    if (@$conn->query($alterSql)) {
                        $addedAny = true;
                    }
                }
            }

            if ($addedAny) {
                $cols = self::getRequestColumns($conn, true);
                $coalesceParts = [];
                foreach (['close_date', 'completed_at', 'started_at', 'assigned_at', 'verified_at', 'created_at'] as $cand) {
                    if (isset($cols[$cand])) {
                        $coalesceParts[] = "`{$cand}`";
                    }
                }
                if (!empty($coalesceParts)) {
                    $expr = 'COALESCE(' . implode(', ', $coalesceParts) . ')';
                    if (isset($cols['updated_at'])) {
                        @$conn->query("UPDATE `fabrication_request` SET `updated_at` = {$expr}");
                    }
                    if (isset($cols['status_updated_at'])) {
                        @$conn->query("UPDATE `fabrication_request` SET `status_updated_at` = {$expr} WHERE `status_updated_at` IS NULL");
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('ensureRequestTimestampColumns warning: ' . $e->getMessage());
        }
    }

    public static function nowDateTime(): string
    {
        return date('Y-m-d H:i:s');
    }

    public static function formatDateTime($value, string $empty = '-', bool $withTz = false): string
    {
        if (empty($value) || $value === '0000-00-00 00:00:00') {
            return $empty;
        }
        $ts = is_numeric($value) ? (int) $value : strtotime((string) $value);
        if ($ts === false || $ts <= 0) {
            return $empty;
        }
        return date('d/m/Y H:i:s', $ts) . ($withTz ? ' WIB' : '');
    }

    public static function currentMonthLabel(?int $timestamp = null): string
    {
        $ts = $timestamp ?? time();
        $months = [
            1  => 'Januari',
            2  => 'Februari',
            3  => 'Maret',
            4  => 'April',
            5  => 'Mei',
            6  => 'Juni',
            7  => 'Juli',
            8  => 'Agustus',
            9  => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $m = (int) date('n', $ts);
        $y = date('Y', $ts);
        return ($months[$m] ?? date('F', $ts)) . ' ' . $y;
    }

    public static function normalizeMonthLabel(?string $raw, ?int $timestamp = null): string
    {
        $val = trim((string) ($raw ?? ''));
        if ($val === '') {
            return self::currentMonthLabel($timestamp);
        }
        if (preg_match('/^(\d{4})-(\d{2})$/', $val, $m)) {
            $ts = strtotime($m[1] . '-' . $m[2] . '-01');
            if ($ts !== false) {
                return self::currentMonthLabel($ts);
            }
        }
        return $val;
    }

    public static function imageUrlOrFallback($path, string $fallback = ''): string
    {
        if (self::hasLocalImage($path)) {
            return self::imageUrl($path);
        }
        return $fallback;
    }

    public static function allowedRoles(): array
    {
        return ['user', 'admin', 'welder'];
    }

    public static function badgeClass($status): string
    {
        $map = [
            'Draft'        => 'badge-draft',
            'Open'         => 'badge-draft',
            'Diajukan'     => 'badge-diajukan',
            'Pending'      => 'badge-diajukan',
            'Diverifikasi' => 'badge-diverifikasi',
            'Ditugaskan'   => 'badge-ditugaskan',
            'Dalam Proses' => 'badge-dalam-proses',
            'Progress'     => 'badge-dalam-proses',
            'Selesai'      => 'badge-selesai',
            'Approved'     => 'badge-selesai',
            'Ditutup'      => 'badge-ditutup',
        ];

        return $map[$status] ?? 'badge-draft';
    }

    public static function canUserEdit($status): bool
    {
        return in_array($status, ['Draft', 'Open', 'Diajukan'], true);
    }

    public static function createSlug(string $title): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        return $slug !== '' ? $slug : 'berita-' . time();
    }
}

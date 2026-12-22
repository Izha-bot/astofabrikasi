<?php
/**
 * Notification Helper
 * Mengirim dan mengelola notifikasi pada tabel notifications
 */
class Notif
{
    private static $db = null;

    private static function getDb()
    {
        if (self::$db === null) {
            self::$db = new Database();
        }
        return self::$db;
    }

    public static function send($targetKnrp, $title, $message, $type = 'info', $link = null)
    {
        if (empty($targetKnrp)) {
            return false;
        }

        $db = self::getDb();
        $db->query("INSERT INTO notifications (user_knrp, title, message, type, link, is_read, created_at)
                     VALUES (:user_knrp, :title, :message, :type, :link, 0, :created_at)");
        $db->bind('user_knrp', $targetKnrp);
        $db->bind('title', $title);
        $db->bind('message', $message);
        $db->bind('type', $type);
        $db->bind('link', $link);
        $db->bind('created_at', Security::nowDateTime());

        try {
            return $db->execute();
        } catch (Throwable $e) {
            error_log('Notification Error: ' . $e->getMessage());
            return false;
        }
    }

    public static function getUnread($knrp, $limit = 10)
    {
        $db = self::getDb();
        $db->query("SELECT * FROM notifications WHERE user_knrp = :knrp AND is_read = 0 ORDER BY created_at DESC LIMIT :limit");
        $db->bind('knrp', $knrp);
        $db->bind('limit', (int) $limit, Database::PARAM_INT);
        return $db->resultSet();
    }

    public static function getAll($knrp, $limit = 50)
    {
        $db = self::getDb();
        $db->query("SELECT * FROM notifications WHERE user_knrp = :knrp ORDER BY created_at DESC LIMIT :limit");
        $db->bind('knrp', $knrp);
        $db->bind('limit', (int) $limit, Database::PARAM_INT);
        return $db->resultSet();
    }

    public static function markRead($id, $knrp = null)
    {
        $db = self::getDb();
        if ($knrp !== null) {
            $db->query("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_knrp = :knrp");
            $db->bind('knrp', $knrp);
        } else {
            $db->query("UPDATE notifications SET is_read = 1 WHERE id = :id");
        }
        $db->bind('id', (int) $id, Database::PARAM_INT);
        return $db->execute();
    }

    public static function markAllRead($knrp)
    {
        $db = self::getDb();
        $db->query("UPDATE notifications SET is_read = 1 WHERE user_knrp = :knrp AND is_read = 0");
        $db->bind('knrp', $knrp);
        return $db->execute();
    }

    public static function countUnread($knrp)
    {
        $db = self::getDb();
        $db->query("SELECT COUNT(*) as total FROM notifications WHERE user_knrp = :knrp AND is_read = 0");
        $db->bind('knrp', $knrp);
        $result = $db->single();
        return $result ? (int) $result['total'] : 0;
    }

    public static function statusChanged($targetKnrp, $requestId, $newStatus)
    {
        $statusLabels = [
            'Draft'        => 'masih dalam status Draft',
            'Diajukan'     => 'telah diajukan untuk diverifikasi',
            'Diverifikasi' => 'berhasil diverifikasi',
            'Ditugaskan'   => 'telah ditugaskan ke welder',
            'Dalam Proses' => 'sedang dalam proses pengerjaan',
            'Selesai'      => 'telah selesai dikerjakan',
            'Ditutup'      => 'telah ditutup dan dinilai',
        ];

        $label = $statusLabels[$newStatus] ?? "diubah menjadi $newStatus";
        $timeStr = Security::formatDateTime(Security::nowDateTime(), '-', true);

        return self::send(
            $targetKnrp,
            'Perubahan Status Laporan',
            'Laporan REP-' . str_pad((string) $requestId, 5, '0', STR_PAD_LEFT) . " $label ($timeStr).",
            $newStatus === 'Selesai' ? 'success' : 'info',
            '/dashboard'
        );
    }

    public static function getWelderKnrpByWelderId(int $welderId): ?string
    {
        if ($welderId <= 0) {
            return null;
        }
        try {
            $db = self::getDb();
            $db->query("SELECT u.knrp
                        FROM welders w
                        LEFT JOIN users u ON w.user_id = u.id
                        WHERE w.id = :id
                        LIMIT 1");
            $db->bind('id', $welderId, Database::PARAM_INT);
            $row = $db->single();
            if (!empty($row['knrp'])) {
                return (string) $row['knrp'];
            }

            $db->query("SELECT u.knrp
                        FROM welders w
                        INNER JOIN users u ON (w.nama = u.nama OR w.nama LIKE CONCAT(u.nama, '%'))
                        WHERE w.id = :id AND u.role = 'welder'
                        LIMIT 1");
            $db->bind('id', $welderId, Database::PARAM_INT);
            $row = $db->single();
            return !empty($row['knrp']) ? (string) $row['knrp'] : null;
        } catch (Throwable $e) {
            error_log('getWelderKnrpByWelderId Error: ' . $e->getMessage());
            return null;
        }
    }

    public static function notifyWelder(int $welderId, string $title, string $message, string $type = 'info', string $link = '/welder'): bool
    {
        $knrp = self::getWelderKnrpByWelderId($welderId);
        if (!$knrp) {
            return false;
        }
        return (bool) self::send($knrp, $title, $message, $type, $link);
    }

    public static function notifyStatusTransition(array $request, string $newStatus, ?string $actorKnrp = null, ?int $welderIdOverride = null): void
    {
        $requestId = (int) ($request['id'] ?? 0);
        if ($requestId <= 0) {
            return;
        }

        $ownerKnrp = $request['request_by_knrp'] ?? '';
        $welderId = $welderIdOverride !== null ? $welderIdOverride : (int) ($request['welder_id'] ?? 0);
        $timeStr = Security::formatDateTime(Security::nowDateTime(), '-', true);
        $code = 'REP-' . str_pad((string) $requestId, 5, '0', STR_PAD_LEFT);
        $type = $newStatus === 'Selesai' ? 'success' : 'info';

        if ($ownerKnrp !== '' && $ownerKnrp !== $actorKnrp) {
            self::statusChanged($ownerKnrp, $requestId, $newStatus);
        }

        if ($welderId > 0) {
            $welderKnrp = self::getWelderKnrpByWelderId($welderId);
            if ($welderKnrp && $welderKnrp !== $actorKnrp && $welderKnrp !== $ownerKnrp) {
                $msg = $newStatus === 'Ditugaskan'
                    ? "Anda ditugaskan pada laporan $code ($timeStr)."
                    : "Status laporan $code diperbarui menjadi \"$newStatus\" ($timeStr).";
                self::send($welderKnrp, 'Pembaruan Status Tugas', $msg, $type, '/welder');
            }
        }

        // Notifikasi admin aktif jika perubahan dilakukan oleh user/welder
        if (($_SESSION['role'] ?? '') !== 'admin') {
            self::notifyActiveAdmins(
                'Perubahan Status Laporan',
                "Laporan $code diubah menjadi \"$newStatus\" ($timeStr).",
                $type,
                '/admin'
            );
        }
    }

    public static function notifyActiveAdmins($title, $message, $type = 'info', $link = '/admin')
    {
        try {
            $db = self::getDb();
            $db->query("SELECT knrp FROM users WHERE role = 'admin' AND status = 'aktif'");
            $admins = $db->resultSet();
            foreach ($admins as $admin) {
                if (!empty($admin['knrp'])) {
                    self::send($admin['knrp'], $title, $message, $type, $link);
                }
            }
            return true;
        } catch (Throwable $e) {
            error_log('Notify Admins Error: ' . $e->getMessage());
            return false;
        }
    }
}

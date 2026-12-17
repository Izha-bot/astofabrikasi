<?php
/**
 * AuditLog Helper
 * Mencatat setiap perubahan penting ke tabel audit_logs
 */
class AuditLog
{
    private static $db = null;

    private static function getDb()
    {
        if (self::$db === null) {
            self::$db = new Database();
        }
        return self::$db;
    }

    public static function log($action, $entity, $entityId = null, $oldValue = null, $newValue = null, $description = null, $userKnrp = null)
    {
        $db = self::getDb();
        $knrp = $userKnrp ?? ($_SESSION['knrp'] ?? null);
        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        $oldJson = is_array($oldValue) ? json_encode($oldValue, JSON_UNESCAPED_UNICODE) : $oldValue;
        $newJson = is_array($newValue) ? json_encode($newValue, JSON_UNESCAPED_UNICODE) : $newValue;

        $db->query("INSERT INTO audit_logs (user_id, user_knrp, action, entity, entity_type, entity_id, old_value, new_value, description, ip_address, created_at)
                     VALUES (:user_id, :user_knrp, :action, :entity, :entity_type, :entity_id, :old_value, :new_value, :description, :ip_address, CURRENT_TIMESTAMP)");
        $db->bind('user_id', $userId, $userId !== null ? Database::PARAM_INT : null);
        $db->bind('user_knrp', $knrp);
        $db->bind('action', $action);
        $db->bind('entity', $entity);
        $db->bind('entity_type', $entity);
        $db->bind('entity_id', (int) ($entityId ?? 0), Database::PARAM_INT);
        $db->bind('old_value', $oldJson);
        $db->bind('new_value', $newJson);
        $db->bind('description', $description);
        $db->bind('ip_address', $ipAddress);

        try {
            return $db->execute();
        } catch (Throwable $e) {
            error_log('AuditLog Error: ' . $e->getMessage());
            return false;
        }
    }

    public static function statusChange($entity, $entityId, $oldStatus, $newStatus)
    {
        return self::log(
            'STATUS_CHANGE',
            $entity,
            $entityId,
            ['status' => $oldStatus],
            ['status' => $newStatus],
            "Status diubah dari '$oldStatus' menjadi '$newStatus'"
        );
    }

    public static function create($entity, $entityId, $data = [])
    {
        return self::log(
            'CREATE',
            $entity,
            $entityId,
            null,
            $data,
            "Data $entity baru dibuat (ID: $entityId)"
        );
    }

    public static function update($entity, $entityId, $oldData = [], $newData = [])
    {
        return self::log(
            'UPDATE',
            $entity,
            $entityId,
            $oldData,
            $newData,
            "Data $entity diperbarui (ID: $entityId)"
        );
    }

    public static function delete($entity, $entityId, $data = [])
    {
        return self::log(
            'DELETE',
            $entity,
            $entityId,
            $data,
            null,
            "Data $entity dihapus (ID: $entityId)"
        );
    }
}

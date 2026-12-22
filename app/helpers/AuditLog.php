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
        try {
            $db = self::getDb();
            $cols = Security::getTableColumns($db->getConnection(), 'audit_logs');
            if (empty($cols)) {
                return false;
            }

            $knrp = $userKnrp ?? ($_SESSION['knrp'] ?? null);
            $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;

            $oldJson = is_array($oldValue) ? json_encode($oldValue, $jsonFlags) : $oldValue;
            $newJson = is_array($newValue) ? json_encode($newValue, $jsonFlags) : $newValue;
            if ($oldJson === false) {
                $oldJson = null;
            }
            if ($newJson === false) {
                $newJson = null;
            }

            $candidates = [
                'user_id'     => [$userId, $userId !== null ? Database::PARAM_INT : null],
                'user_knrp'   => [$knrp, null],
                'action'      => [$action, null],
                'entity'      => [$entity, null],
                'entity_type' => [$entity, null],
                'entity_id'   => [(int) ($entityId ?? 0), Database::PARAM_INT],
                'old_value'   => [$oldJson, null],
                'new_value'   => [$newJson, null],
                'description' => [$description, null],
                'ip_address'  => [$ipAddress, null],
                'created_at'  => [Security::nowDateTime(), null],
            ];

            $fieldNames = [];
            $placeholders = [];
            $binds = [];
            foreach ($candidates as $col => $meta) {
                if (isset($cols[$col])) {
                    $fieldNames[] = $col;
                    $placeholders[] = ':' . $col;
                    $binds[$col] = $meta;
                }
            }
            if (empty($fieldNames)) {
                return false;
            }

            $db->query('INSERT INTO audit_logs (' . implode(', ', $fieldNames) . ') VALUES (' . implode(', ', $placeholders) . ')');
            foreach ($binds as $col => [$val, $type]) {
                $db->bind($col, $val, $type);
            }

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
        $ts = Security::formatDateTime(Security::nowDateTime(), '-', true);
        return self::log(
            'DELETE',
            $entity,
            $entityId,
            $data,
            ['deleted_at' => Security::nowDateTime()],
            "Data $entity dihapus (ID: $entityId) pada $ts"
        );
    }

    public static function getByEntityId(string $entity, int $entityId, int $limit = 30): array
    {
        try {
            $db = self::getDb();
            $cols = Security::getTableColumns($db->getConnection(), 'audit_logs');
            if (empty($cols) || !isset($cols['entity_id'])) {
                return [];
            }
            $whereParts = [];
            if (isset($cols['entity'])) {
                $whereParts[] = 'al.entity = :entity';
            }
            if (isset($cols['entity_type'])) {
                $whereParts[] = 'al.entity_type = :entity_type';
            }
            $where = !empty($whereParts) ? '(' . implode(' OR ', $whereParts) . ') AND ' : '';
            $db->query("SELECT al.*, u.nama AS actor_nama, u.role AS actor_role
                        FROM audit_logs al
                        LEFT JOIN users u ON al.user_knrp = u.knrp
                        WHERE {$where}al.entity_id = :entity_id
                        ORDER BY al.created_at DESC, al.id DESC
                        LIMIT :limit");
            if (isset($cols['entity'])) {
                $db->bind('entity', $entity);
            }
            if (isset($cols['entity_type'])) {
                $db->bind('entity_type', $entity);
            }
            $db->bind('entity_id', $entityId, Database::PARAM_INT);
            $db->bind('limit', max(1, min(100, $limit)), Database::PARAM_INT);
            return $db->resultSet();
        } catch (Throwable $e) {
            error_log('AuditLog::getByEntityId Error: ' . $e->getMessage());
            return [];
        }
    }

    public static function getRecentByEntity(string $entity = 'fabrication_request', int $limit = 50): array
    {
        try {
            $db = self::getDb();
            $cols = Security::getTableColumns($db->getConnection(), 'audit_logs');
            if (empty($cols)) {
                return [];
            }
            $whereParts = [];
            if (isset($cols['entity'])) {
                $whereParts[] = 'al.entity = :entity';
            }
            if (isset($cols['entity_type'])) {
                $whereParts[] = 'al.entity_type = :entity_type';
            }
            $where = !empty($whereParts) ? 'WHERE (' . implode(' OR ', $whereParts) . ')' : '';
            $db->query("SELECT al.*, u.nama AS actor_nama, u.role AS actor_role
                        FROM audit_logs al
                        LEFT JOIN users u ON al.user_knrp = u.knrp
                        {$where}
                        ORDER BY al.created_at DESC, al.id DESC
                        LIMIT :limit");
            if (isset($cols['entity'])) {
                $db->bind('entity', $entity);
            }
            if (isset($cols['entity_type'])) {
                $db->bind('entity_type', $entity);
            }
            $db->bind('limit', max(1, min(150, $limit)), Database::PARAM_INT);
            return $db->resultSet();
        } catch (Throwable $e) {
            error_log('AuditLog::getRecentByEntity Error: ' . $e->getMessage());
            return [];
        }
    }
}

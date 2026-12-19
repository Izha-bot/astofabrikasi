<?php
class WelderModel
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    public function getLastInsertId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    public function getWelderByUserId($userId)
    {
        $this->db->query("SELECT * FROM welders WHERE user_id = :user_id LIMIT 1");
        $this->db->bind('user_id', (int) $userId, Database::PARAM_INT);
        return $this->db->single();
    }

    public function getWelderForUser($knrp, $userId = 0)
    {
        if ($userId) {
            $welder = $this->getWelderByUserId($userId);
            if ($welder) {
                return $welder;
            }
        }

        $this->db->query("SELECT w.* FROM welders w
                          INNER JOIN users u ON (w.nama = u.nama OR w.nama LIKE CONCAT(u.nama, '%'))
                          WHERE u.knrp = :knrp
                          LIMIT 1");
        $this->db->bind('knrp', $knrp);
        return $this->db->single();
    }

    public function getActiveWelders($limit = 8)
    {
        $this->db->query("SELECT * FROM welders WHERE is_active = 1 ORDER BY nama ASC LIMIT :limit");
        $this->db->bind('limit', (int) $limit, Database::PARAM_INT);
        return $this->db->resultSet();
    }

    public function getAllWelders()
    {
        $this->db->query("SELECT w.*, u.knrp AS user_knrp, u.nama AS user_nama,
                                 (SELECT COUNT(*) FROM fabrication_request fr WHERE fr.welder_id = w.id) AS total_tasks
                          FROM welders w
                          LEFT JOIN users u ON w.user_id = u.id
                          ORDER BY w.id DESC");
        return $this->db->resultSet();
    }

    public function addWelder($data)
    {
        $userId = !empty($data['user_id']) ? (int) $data['user_id'] : null;
        $this->db->query("INSERT INTO welders (user_id, nama, is_active, foto) VALUES (:user_id, :nama, :is_active, :foto)");
        $this->db->bind('user_id', $userId, $userId !== null ? Database::PARAM_INT : null);
        $this->db->bind('nama', $data['nama']);
        $this->db->bind('is_active', (int) ($data['is_active'] ?? 1), Database::PARAM_INT);
        $this->db->bind('foto', $data['foto'] ?? null);
        return $this->db->execute();
    }

    public function getWelderById($id)
    {
        $this->db->query("SELECT * FROM welders WHERE id = :id LIMIT 1");
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        return $this->db->single();
    }

    public function updateWelder($data)
    {
        $this->db->query("UPDATE welders SET nama = :nama, is_active = :is_active WHERE id = :id");
        $this->db->bind('nama', $data['nama']);
        $this->db->bind('is_active', (int) $data['is_active'], Database::PARAM_INT);
        $this->db->bind('id', (int) $data['id'], Database::PARAM_INT);
        return $this->db->execute();
    }

    public function updateWelderFull($id, $nama, $isActive, $foto = null, $userId = null, bool $removeFoto = false)
    {
        $existing = $this->getWelderById($id);
        if (!$existing) {
            return false;
        }

        $shouldRemoveFoto = ($foto === null) && $removeFoto;
        $query = "UPDATE welders SET nama = :nama, is_active = :is_active, user_id = :user_id";
        if ($foto !== null) {
            $query .= ", foto = :foto";
        } elseif ($shouldRemoveFoto) {
            $query .= ", foto = NULL";
        }
        $query .= " WHERE id = :id";

        $uid = ($userId !== null && (int) $userId > 0) ? (int) $userId : null;

        $this->db->query($query);
        $this->db->bind('nama', $nama);
        $this->db->bind('is_active', (int) $isActive, Database::PARAM_INT);
        $this->db->bind('user_id', $uid, $uid !== null ? Database::PARAM_INT : null);
        if ($foto !== null) {
            $this->db->bind('foto', $foto);
        }
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $ok = $this->db->execute();

        if ($ok && ($foto !== null || $shouldRemoveFoto) && !empty($existing['foto']) && $existing['foto'] !== $foto) {
            Security::deleteFile($existing['foto']);
        }
        return $ok;
    }

    public function deleteWelder($id)
    {
        $existing = $this->getWelderById($id);
        if (!$existing) {
            return false;
        }

        $this->db->query("DELETE FROM welders WHERE id = :id");
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $ok = $this->db->execute();

        if ($ok && !empty($existing['foto'])) {
            Security::deleteFile($existing['foto']);
        }
        return $ok;
    }

    public function countRequestsByWelder($id)
    {
        $this->db->query("SELECT COUNT(*) AS total FROM fabrication_request WHERE welder_id = :id");
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $res = $this->db->single();
        return (int) ($res['total'] ?? 0);
    }
}

<?php
class UserModel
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

    public function getUserByKnrpAndRole($knrp, $role)
    {
        $this->db->query("SELECT * FROM users WHERE knrp = :knrp AND role = :role LIMIT 1");
        $this->db->bind('knrp', $knrp);
        $this->db->bind('role', $role);
        return $this->db->single();
    }

    public function checkKnrpExists($knrp)
    {
        $this->db->query("SELECT id FROM users WHERE knrp = :knrp LIMIT 1");
        $this->db->bind('knrp', $knrp);
        return (bool) $this->db->single();
    }

    public function registerUser($data)
    {
        $this->db->query("INSERT INTO users (knrp, nama, email, phone, password_hash, role, status)
                          VALUES (:knrp, :nama, :email, :phone, :password_hash, :role, :status)");
        $this->db->bind('knrp', $data['knrp']);
        $this->db->bind('nama', $data['nama']);
        $this->db->bind('email', $data['email'] ?? null);
        $this->db->bind('phone', $data['phone'] ?? null);
        $this->db->bind('password_hash', $data['password_hash']);
        $this->db->bind('role', $data['role'] ?? 'user');
        $this->db->bind('status', $data['status'] ?? 'aktif');
        return $this->db->execute();
    }

    public function register($knrp, $nama, $password, $role = 'user', $email = null, $phone = null, $status = 'aktif')
    {
        return $this->registerUser([
            'knrp'          => $knrp,
            'nama'          => $nama,
            'email'         => $email,
            'phone'         => $phone,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => $role,
            'status'        => $status,
        ]);
    }

    public function updateUser($knrp, $nama, $role, $email = null, $phone = null, $status = null, $newPassword = null)
    {
        $query = "UPDATE users SET nama = :nama, role = :role, email = :email, phone = :phone";
        if ($status !== null && in_array($status, ['aktif', 'non-aktif'], true)) {
            $query .= ", status = :status";
        }
        if ($newPassword !== null && $newPassword !== '') {
            $query .= ", password_hash = :password_hash";
        }
        $query .= " WHERE knrp = :knrp";

        $this->db->query($query);
        $this->db->bind('nama', $nama);
        $this->db->bind('role', $role);
        $this->db->bind('email', $email ?: null);
        $this->db->bind('phone', $phone ?: null);
        if ($status !== null && in_array($status, ['aktif', 'non-aktif'], true)) {
            $this->db->bind('status', $status);
        }
        if ($newPassword !== null && $newPassword !== '') {
            $this->db->bind('password_hash', password_hash($newPassword, PASSWORD_DEFAULT));
        }
        $this->db->bind('knrp', $knrp);
        return $this->db->execute();
    }

    public function toggleStatus($knrp, $status)
    {
        if (!in_array($status, ['aktif', 'non-aktif'], true)) {
            return false;
        }
        $this->db->query("UPDATE users SET status = :status WHERE knrp = :knrp");
        $this->db->bind('status', $status);
        $this->db->bind('knrp', $knrp);
        return $this->db->execute();
    }

    public function getAllUsers()
    {
        $this->db->query("SELECT id, knrp, nama, email, phone, role, status, created_at FROM users ORDER BY created_at DESC, id DESC");
        return $this->db->resultSet();
    }

    public function getUsersByRole($role)
    {
        $this->db->query("SELECT id, knrp, nama, email, phone, role, status FROM users WHERE role = :role AND status = 'aktif' ORDER BY nama ASC");
        $this->db->bind('role', $role);
        return $this->db->resultSet();
    }

    public function getUserByKnrp($knrp)
    {
        $this->db->query("SELECT id, knrp, nama, email, phone, role, status, created_at FROM users WHERE knrp = :knrp LIMIT 1");
        $this->db->bind('knrp', $knrp);
        return $this->db->single();
    }

    public function deleteUser($knrp)
    {
        $this->db->query("DELETE FROM users WHERE knrp = :knrp AND role != 'admin'");
        $this->db->bind('knrp', $knrp);
        return $this->db->execute();
    }

    public function updateRole($knrp, $role)
    {
        $this->db->query("UPDATE users SET role = :role WHERE knrp = :knrp");
        $this->db->bind('role', $role);
        $this->db->bind('knrp', $knrp);
        return $this->db->execute();
    }

    public function countRequestsByUser($knrp)
    {
        $this->db->query("SELECT COUNT(*) AS total FROM fabrication_request WHERE request_by_knrp = :knrp");
        $this->db->bind('knrp', $knrp);
        $result = $this->db->single();
        return (int) ($result['total'] ?? 0);
    }
}

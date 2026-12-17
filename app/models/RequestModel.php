<?php
class RequestModel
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

    public function getLatestRequests($limit = 6)
    {
        $this->db->query("SELECT fr.*, w.nama AS welder_nama, u.nama AS user_nama,
                                 a.interest, a.responsibility, a.attitude, a.notes AS assessment_notes
                          FROM fabrication_request AS fr
                          LEFT JOIN welders AS w ON fr.welder_id = w.id
                          LEFT JOIN users AS u ON fr.request_by_knrp = u.knrp
                          LEFT JOIN assessments AS a ON fr.id = a.request_id
                          ORDER BY fr.created_at DESC, fr.id DESC
                          LIMIT :limit");
        $this->db->bind('limit', (int) $limit, Database::PARAM_INT);
        return $this->db->resultSet();
    }

    public function getAllRequests()
    {
        $this->db->query("SELECT fr.*, w.nama AS welder_nama, u.nama AS user_nama,
                                 au.nama AS admin_approve_by_nama,
                                 vu.nama AS verified_by_nama,
                                 a.interest, a.responsibility, a.attitude, a.notes AS assessment_notes
                          FROM fabrication_request AS fr
                          LEFT JOIN welders AS w ON fr.welder_id = w.id
                          LEFT JOIN users AS u ON fr.request_by_knrp = u.knrp
                          LEFT JOIN users AS au ON fr.approve_by = au.knrp
                          LEFT JOIN users AS vu ON fr.verified_by = vu.knrp
                          LEFT JOIN assessments AS a ON fr.id = a.request_id
                          ORDER BY fr.created_at DESC, fr.id DESC");
        return $this->db->resultSet();
    }

    public function getById($id)
    {
        $this->db->query("SELECT fr.*, w.nama AS welder_nama, u.nama AS user_nama,
                                 au.nama AS admin_approve_by_nama,
                                 vu.nama AS verified_by_nama,
                                 a.interest, a.responsibility, a.attitude, a.notes AS assessment_notes
                          FROM fabrication_request AS fr
                          LEFT JOIN welders AS w ON fr.welder_id = w.id
                          LEFT JOIN users AS u ON fr.request_by_knrp = u.knrp
                          LEFT JOIN users AS au ON fr.approve_by = au.knrp
                          LEFT JOIN users AS vu ON fr.verified_by = vu.knrp
                          LEFT JOIN assessments AS a ON fr.id = a.request_id
                          WHERE fr.id = :id");
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        return $this->db->single();
    }

    public function getRequestsByUser($knrp)
    {
        $this->db->query("SELECT fr.*, w.nama AS welder_nama, au.nama AS admin_approve_by_nama,
                                 a.interest, a.responsibility, a.attitude, a.notes AS assessment_notes
                          FROM fabrication_request AS fr
                          LEFT JOIN welders AS w ON fr.welder_id = w.id
                          LEFT JOIN users AS au ON fr.approve_by = au.knrp
                          LEFT JOIN assessments AS a ON fr.id = a.request_id
                          WHERE fr.request_by_knrp = :knrp
                          ORDER BY fr.created_at DESC, fr.id DESC");
        $this->db->bind('knrp', $knrp);
        return $this->db->resultSet();
    }

    public function addRequest($data)
    {
        $cols = ['month', 'description', 'qty', 'keperluan', 'lokasi', 'request_by_knrp', 'photo'];
        $vals = [':month', ':description', ':qty', ':keperluan', ':lokasi', ':request_by_knrp', ':photo'];

        $status = !empty($data['status']) ? Security::normalizeStatus($data['status']) : 'Diajukan';
        if ($status) {
            $cols[] = 'status';
            $vals[] = ':status';
        }

        $welderId = !empty($data['welder_id']) ? (int) $data['welder_id'] : 0;
        if ($welderId > 0) {
            $cols[] = 'welder_id';
            $vals[] = ':welder_id';
            $cols[] = 'assigned_at';
            $vals[] = 'CURRENT_TIMESTAMP';
        }

        if (isset($data['remark']) && $data['remark'] !== '') {
            $cols[] = 'remark';
            $vals[] = ':remark';
        }

        $query = 'INSERT INTO fabrication_request (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ')';
        $this->db->query($query);
        $this->db->bind('month', $data['month']);
        $this->db->bind('description', $data['description']);
        $this->db->bind('qty', max(1, (int) ($data['qty'] ?? 1)), Database::PARAM_INT);
        $this->db->bind('keperluan', $data['keperluan']);
        $this->db->bind('lokasi', $data['lokasi']);
        $this->db->bind('request_by_knrp', $data['request_by_knrp']);
        $this->db->bind('photo', $data['photo'] ?? null);

        if ($status) {
            $this->db->bind('status', $status);
        }
        if ($welderId > 0) {
            $this->db->bind('welder_id', $welderId, Database::PARAM_INT);
        }
        if (isset($data['remark']) && $data['remark'] !== '') {
            $this->db->bind('remark', $data['remark']);
        }

        return $this->db->execute();
    }

    public function updateRequest($data)
    {
        $query = "UPDATE fabrication_request
                  SET month = :month,
                      description = :description,
                      qty = :qty,
                      keperluan = :keperluan,
                      lokasi = :lokasi";

        if (!empty($data['photo'])) {
            $query .= ", photo = :photo";
        }

        $query .= " WHERE id = :id AND request_by_knrp = :knrp";

        $this->db->query($query);
        $this->db->bind('month', $data['month']);
        $this->db->bind('description', $data['description']);
        $this->db->bind('qty', max(1, (int) ($data['qty'] ?? 1)), Database::PARAM_INT);
        $this->db->bind('keperluan', $data['keperluan']);
        $this->db->bind('lokasi', $data['lokasi']);
        if (!empty($data['photo'])) {
            $this->db->bind('photo', $data['photo']);
        }
        $this->db->bind('id', (int) $data['id'], Database::PARAM_INT);
        $this->db->bind('knrp', $data['request_by_knrp']);
        return $this->db->execute();
    }

    public function checkStatus($id, $knrp)
    {
        $this->db->query("SELECT id, status, photo FROM fabrication_request WHERE id = :id AND request_by_knrp = :knrp");
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $this->db->bind('knrp', $knrp);
        return $this->db->single();
    }

    public function deleteRequest($id, $knrp)
    {
        $this->db->query("DELETE FROM fabrication_request WHERE id = :id AND request_by_knrp = :knrp");
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $this->db->bind('knrp', $knrp);
        return $this->db->execute();
    }

    public function getStatusCounts()
    {
        $this->db->query("SELECT status, COUNT(*) AS total FROM fabrication_request GROUP BY status");
        $rows = $this->db->resultSet();
        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    public function getMonthlyCounts()
    {
        $this->db->query("SELECT month, COUNT(*) AS total FROM fabrication_request GROUP BY month ORDER BY MIN(created_at) ASC");
        $rows = $this->db->resultSet();
        $counts = [];
        foreach ($rows as $row) {
            $counts[$row['month'] ?: 'Lainnya'] = (int) $row['total'];
        }
        return $counts;
    }

    public function getByIdAndWelder($id, $welderId)
    {
        $this->db->query("SELECT * FROM fabrication_request WHERE id = :id AND welder_id = :welder_id");
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $this->db->bind('welder_id', (int) $welderId, Database::PARAM_INT);
        return $this->db->single();
    }

    public function getRequestsByWelder($welderId)
    {
        $this->db->query("SELECT fr.*, u.nama AS user_nama,
                                 a.interest, a.responsibility, a.attitude, a.notes AS assessment_notes
                          FROM fabrication_request fr
                          LEFT JOIN users u ON fr.request_by_knrp = u.knrp
                          LEFT JOIN assessments a ON fr.id = a.request_id
                          WHERE fr.welder_id = :welder_id
                          ORDER BY fr.created_at DESC, fr.id DESC");
        $this->db->bind('welder_id', (int) $welderId, Database::PARAM_INT);
        return $this->db->resultSet();
    }

    public function updateStatus($id, $status, $actorKnrp = null, $remark = null)
    {
        if (!Security::isValidStatus($status)) {
            return false;
        }

        $query = "UPDATE fabrication_request SET status = :status";

        if ($status === 'Diverifikasi') {
            $query .= ", approve_by = :actor_knrp, verified_by = :verified_knrp, verified_at = COALESCE(verified_at, CURRENT_TIMESTAMP)";
        } elseif ($status === 'Diajukan' && $actorKnrp !== null) {
            $query .= ", approve_by = :actor_knrp";
        } elseif ($status === 'Ditugaskan') {
            $query .= ", assigned_at = COALESCE(assigned_at, CURRENT_TIMESTAMP)";
        } elseif ($status === 'Selesai') {
            $query .= ", completed_at = COALESCE(completed_at, CURRENT_TIMESTAMP)";
        } elseif ($status === 'Ditutup') {
            $query .= ", close_date = COALESCE(close_date, CURRENT_TIMESTAMP)";
        }

        if ($remark !== null) {
            $query .= ", remark = :remark";
        }

        $query .= " WHERE id = :id";

        $this->db->query($query);
        $this->db->bind('status', $status);
        if ($status === 'Diverifikasi') {
            $this->db->bind('actor_knrp', $actorKnrp);
            $this->db->bind('verified_knrp', $actorKnrp);
        } elseif ($status === 'Diajukan' && $actorKnrp !== null) {
            $this->db->bind('actor_knrp', $actorKnrp);
        }
        if ($remark !== null) {
            $this->db->bind('remark', $remark);
        }
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        return $this->db->execute();
    }

    public function assignWelder($id, $welderId)
    {
        $this->db->query("UPDATE fabrication_request
                          SET welder_id = :welder_id,
                              assigned_at = CURRENT_TIMESTAMP,
                              status = 'Ditugaskan'
                          WHERE id = :id");
        $this->db->bind('welder_id', (int) $welderId, Database::PARAM_INT);
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        return $this->db->execute();
    }

    public function adminDeleteRequest($id)
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return false;
        }

        $this->db->query("DELETE FROM assessments WHERE request_id = :request_id");
        $this->db->bind('request_id', (int) $id, Database::PARAM_INT);
        $this->db->execute();

        $this->db->query("DELETE FROM fabrication_request WHERE id = :id");
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $ok = $this->db->execute();

        if ($ok && !empty($existing['photo'])) {
            Security::deleteFile($existing['photo']);
        }
        return $ok;
    }

    public function adminBulkDeleteRequests(array $ids)
    {
        if (empty($ids)) {
            return 0;
        }
        $deleted = 0;
        $this->db->beginTransaction();
        try {
            foreach ($ids as $id) {
                $id = (int) $id;
                if ($id > 0 && $this->adminDeleteRequest($id)) {
                    $deleted++;
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            error_log('Bulk delete error: ' . $e->getMessage());
            return 0;
        }
        return $deleted;
    }

    public function updatePhoto($id, $photo)
    {
        $existing = $this->getById($id);
        $this->db->query("UPDATE fabrication_request SET photo = :photo WHERE id = :id");
        $this->db->bind('photo', $photo);
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $ok = $this->db->execute();
        if ($ok && $existing && !empty($existing['photo']) && $existing['photo'] !== $photo) {
            Security::deleteFile($existing['photo']);
        }
        return $ok;
    }

    public function adminUpdate($id, $data, $photo = null, ?string $actorKnrp = null)
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return false;
        }

        $welderId = isset($data['welder_id']) && (int) $data['welder_id'] > 0 ? (int) $data['welder_id'] : null;
        $status = Security::normalizeStatus($data['status'] ?? $existing['status']) ?? $existing['status'];

        $query = "UPDATE fabrication_request
                  SET month = :month,
                      description = :description,
                      qty = :qty,
                      keperluan = :keperluan,
                      lokasi = :lokasi,
                      status = :status,
                      welder_id = :welder_id,
                      remark = :remark";

        if ($status === 'Diverifikasi' && $existing['status'] !== 'Diverifikasi') {
            $query .= ", approve_by = :approve_by, verified_by = :verified_by, verified_at = COALESCE(verified_at, CURRENT_TIMESTAMP)";
        } elseif ($status === 'Ditugaskan' && $existing['status'] !== 'Ditugaskan') {
            $query .= ", assigned_at = COALESCE(assigned_at, CURRENT_TIMESTAMP)";
        } elseif ($status === 'Selesai' && $existing['status'] !== 'Selesai') {
            $query .= ", completed_at = COALESCE(completed_at, CURRENT_TIMESTAMP)";
        } elseif ($status === 'Ditutup' && $existing['status'] !== 'Ditutup') {
            $query .= ", close_date = COALESCE(close_date, CURRENT_TIMESTAMP)";
        }

        if ($photo !== null) {
            $query .= ", photo = :photo";
        }

        $query .= " WHERE id = :id";

        $this->db->query($query);
        $this->db->bind('month', $data['month']);
        $this->db->bind('description', $data['description']);
        $this->db->bind('qty', max(1, (int) $data['qty']), Database::PARAM_INT);
        $this->db->bind('keperluan', $data['keperluan']);
        $this->db->bind('lokasi', $data['lokasi']);
        $this->db->bind('status', $status);
        $this->db->bind('welder_id', $welderId, $welderId !== null ? Database::PARAM_INT : null);
        $this->db->bind('remark', $data['remark'] ?? $existing['remark']);

        if ($status === 'Diverifikasi' && $existing['status'] !== 'Diverifikasi') {
            $this->db->bind('approve_by', $actorKnrp);
            $this->db->bind('verified_by', $actorKnrp);
        }

        if ($photo !== null) {
            $this->db->bind('photo', $photo);
        }

        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $ok = $this->db->execute();

        if ($ok && $photo !== null && !empty($existing['photo']) && $existing['photo'] !== $photo) {
            Security::deleteFile($existing['photo']);
        }

        return $ok;
    }

    public function getAssessmentByRequestId($requestId)
    {
        $this->db->query("SELECT * FROM assessments WHERE request_id = :request_id");
        $this->db->bind('request_id', (int) $requestId, Database::PARAM_INT);
        return $this->db->single();
    }

    public function rateRequest($data)
    {
        if ($this->getAssessmentByRequestId($data['request_id'])) {
            return false;
        }

        $interest = max(1, min(4, (int) $data['interest']));
        $responsibility = max(1, min(4, (int) $data['responsibility']));
        $attitude = max(1, min(4, (int) $data['attitude']));
        $welderId = (int) ($data['welder_id'] ?? 0);

        $this->db->query("INSERT INTO assessments (request_id, welder_id, evaluator_knrp, interest, responsibility, attitude, notes)
                          VALUES (:request_id, :welder_id, :evaluator_knrp, :interest, :responsibility, :attitude, :notes)");
        $this->db->bind('request_id', (int) $data['request_id'], Database::PARAM_INT);
        $this->db->bind('welder_id', $welderId, Database::PARAM_INT);
        $this->db->bind('evaluator_knrp', $data['evaluator_knrp']);
        $this->db->bind('interest', $interest, Database::PARAM_INT);
        $this->db->bind('responsibility', $responsibility, Database::PARAM_INT);
        $this->db->bind('attitude', $attitude, Database::PARAM_INT);
        $this->db->bind('notes', $data['notes']);
        $ok = $this->db->execute();

        if ($ok) {
            $this->updateStatus($data['request_id'], 'Ditutup');
        }
        return $ok;
    }
}

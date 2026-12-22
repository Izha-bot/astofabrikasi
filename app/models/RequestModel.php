<?php
class RequestModel
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
        Security::ensureRequestImageColumns($this->db->getConnection());
        Security::ensureRequestTimestampColumns($this->db->getConnection());
    }

    public function getLastError(): string
    {
        return $this->db->getLastError();
    }

    public function getLastInsertId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    private function hasCol(string $col): bool
    {
        $cols = Security::getRequestColumns($this->db->getConnection());
        return empty($cols) ? true : isset($cols[$col]);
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
        $now = Security::nowDateTime();
        $month = Security::normalizeMonthLabel($data['month'] ?? '');
        $status = !empty($data['status']) ? Security::normalizeStatus($data['status']) : 'Diajukan';
        $welderId = !empty($data['welder_id']) ? (int) $data['welder_id'] : 0;

        $fieldMap = [
            'month'           => $month,
            'description'     => $data['description'],
            'qty'             => max(1, (int) ($data['qty'] ?? 1)),
            'keperluan'       => $data['keperluan'],
            'lokasi'          => $data['lokasi'],
            'request_by_knrp' => $data['request_by_knrp'],
            'photo'           => $data['photo'] ?? null,
        ];

        if ($this->hasCol('result_photo')) {
            $fieldMap['result_photo'] = $data['result_photo'] ?? null;
        }
        if ($this->hasCol('created_at')) {
            $fieldMap['created_at'] = $now;
        }
        if ($this->hasCol('updated_at')) {
            $fieldMap['updated_at'] = $now;
        }
        if ($this->hasCol('status_updated_at')) {
            $fieldMap['status_updated_at'] = $now;
        }
        if ($status) {
            $fieldMap['status'] = $status;
        }
        if ($welderId > 0) {
            $fieldMap['welder_id'] = $welderId;
            if ($this->hasCol('assigned_at')) {
                $fieldMap['assigned_at'] = $now;
            }
        }
        if ($status === 'Diverifikasi') {
            if ($this->hasCol('verified_at')) {
                $fieldMap['verified_at'] = $now;
            }
            if (!empty($data['actor_knrp'])) {
                if ($this->hasCol('verified_by')) {
                    $fieldMap['verified_by'] = $data['actor_knrp'];
                }
                if ($this->hasCol('approve_by')) {
                    $fieldMap['approve_by'] = $data['actor_knrp'];
                }
            }
        } elseif ($status === 'Ditugaskan' && $welderId <= 0 && $this->hasCol('assigned_at')) {
            $fieldMap['assigned_at'] = $now;
        } elseif ($status === 'Dalam Proses' && $this->hasCol('started_at')) {
            $fieldMap['started_at'] = $now;
        } elseif ($status === 'Selesai' && $this->hasCol('completed_at')) {
            $fieldMap['completed_at'] = $now;
        } elseif ($status === 'Ditutup' && $this->hasCol('close_date')) {
            $fieldMap['close_date'] = $now;
        }
        if (isset($data['remark']) && $data['remark'] !== '') {
            $fieldMap['remark'] = $data['remark'];
        }

        $cols = array_keys($fieldMap);
        $vals = array_map(static fn($c) => ':' . $c, $cols);

        $query = 'INSERT INTO fabrication_request (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ')';
        $this->db->query($query);
        foreach ($fieldMap as $col => $val) {
            $type = ($col === 'qty' || $col === 'welder_id') ? Database::PARAM_INT : null;
            $this->db->bind($col, $val, $type);
        }

        return $this->db->execute();
    }

    public function updateRequest($data)
    {
        $now = Security::nowDateTime();
        $hasNewPhoto = !empty($data['photo']);
        $removePhoto = !$hasNewPhoto && !empty($data['remove_photo']);
        $month = Security::normalizeMonthLabel($data['month'] ?? '');

        $sets = [
            'month = :month',
            'description = :description',
            'qty = :qty',
            'keperluan = :keperluan',
            'lokasi = :lokasi',
        ];
        if ($this->hasCol('updated_at')) {
            $sets[] = 'updated_at = :updated_at';
        }
        if ($hasNewPhoto) {
            $sets[] = 'photo = :photo';
        } elseif ($removePhoto) {
            $sets[] = 'photo = NULL';
        }

        $query = "UPDATE fabrication_request SET " . implode(', ', $sets) . " WHERE id = :id AND request_by_knrp = :knrp";

        $this->db->query($query);
        $this->db->bind('month', $month);
        $this->db->bind('description', $data['description']);
        $this->db->bind('qty', max(1, (int) ($data['qty'] ?? 1)), Database::PARAM_INT);
        $this->db->bind('keperluan', $data['keperluan']);
        $this->db->bind('lokasi', $data['lokasi']);
        if ($this->hasCol('updated_at')) {
            $this->db->bind('updated_at', $now);
        }
        if ($hasNewPhoto) {
            $this->db->bind('photo', $data['photo']);
        }
        $this->db->bind('id', (int) $data['id'], Database::PARAM_INT);
        $this->db->bind('knrp', $data['request_by_knrp']);
        return $this->db->execute();
    }

    public function checkStatus($id, $knrp)
    {
        $this->db->query("SELECT * FROM fabrication_request WHERE id = :id AND request_by_knrp = :knrp");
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

        $now = Security::nowDateTime();
        $sets = ['status = :status'];
        $binds = ['status' => $status];

        if ($this->hasCol('updated_at')) {
            $sets[] = 'updated_at = :updated_at';
            $binds['updated_at'] = $now;
        }
        if ($this->hasCol('status_updated_at')) {
            $sets[] = 'status_updated_at = :status_updated_at';
            $binds['status_updated_at'] = $now;
        }

        if ($status === 'Diverifikasi') {
            if ($this->hasCol('approve_by') && $actorKnrp !== null) {
                $sets[] = 'approve_by = :actor_knrp';
                $binds['actor_knrp'] = $actorKnrp;
            }
            if ($this->hasCol('verified_by') && $actorKnrp !== null) {
                $sets[] = 'verified_by = :verified_knrp';
                $binds['verified_knrp'] = $actorKnrp;
            }
            if ($this->hasCol('verified_at')) {
                $sets[] = 'verified_at = :verified_at';
                $binds['verified_at'] = $now;
            }
        } elseif ($status === 'Diajukan' && $actorKnrp !== null && $this->hasCol('approve_by')) {
            $sets[] = 'approve_by = :actor_knrp';
            $binds['actor_knrp'] = $actorKnrp;
        } elseif ($status === 'Ditugaskan' && $this->hasCol('assigned_at')) {
            $sets[] = 'assigned_at = :assigned_at';
            $binds['assigned_at'] = $now;
        } elseif ($status === 'Dalam Proses' && $this->hasCol('started_at')) {
            $sets[] = 'started_at = :started_at';
            $binds['started_at'] = $now;
        } elseif ($status === 'Selesai' && $this->hasCol('completed_at')) {
            $sets[] = 'completed_at = :completed_at';
            $binds['completed_at'] = $now;
        } elseif ($status === 'Ditutup' && $this->hasCol('close_date')) {
            $sets[] = 'close_date = :close_date';
            $binds['close_date'] = $now;
        }

        if ($remark !== null && $this->hasCol('remark')) {
            $sets[] = 'remark = :remark';
            $binds['remark'] = $remark;
        }

        $query = "UPDATE fabrication_request SET " . implode(', ', $sets) . " WHERE id = :id";

        $this->db->query($query);
        foreach ($binds as $key => $val) {
            $this->db->bind($key, $val);
        }
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        return $this->db->execute();
    }

    public function assignWelder($id, $welderId)
    {
        $now = Security::nowDateTime();
        $sets = ['welder_id = :welder_id', "status = 'Ditugaskan'"];
        $binds = [];

        if ($this->hasCol('assigned_at')) {
            $sets[] = 'assigned_at = :assigned_at';
            $binds['assigned_at'] = $now;
        }
        if ($this->hasCol('updated_at')) {
            $sets[] = 'updated_at = :updated_at';
            $binds['updated_at'] = $now;
        }
        if ($this->hasCol('status_updated_at')) {
            $sets[] = 'status_updated_at = :status_updated_at';
            $binds['status_updated_at'] = $now;
        }

        $this->db->query("UPDATE fabrication_request SET " . implode(', ', $sets) . " WHERE id = :id");
        $this->db->bind('welder_id', (int) $welderId, Database::PARAM_INT);
        foreach ($binds as $key => $val) {
            $this->db->bind($key, $val);
        }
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

        if ($ok) {
            if (!empty($existing['photo'])) {
                Security::deleteFile($existing['photo']);
            }
            if (!empty($existing['result_photo'])) {
                Security::deleteFile($existing['result_photo']);
            }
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
        return $this->updatePhotos($id, ['photo' => $photo]);
    }

    public function updateResultPhoto($id, ?string $resultPhoto)
    {
        return $this->updatePhotos($id, ['result_photo' => $resultPhoto]);
    }

    /**
     * Memperbarui atau menghapus foto Request (`photo`) dan foto hasil pengerjaan (`result_photo`)
     * secara independen tanpa saling menimpa atau menghapus satu sama lain.
     */
    public function updatePhotos($id, array $options): bool
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return false;
        }

        $newPhoto = $options['photo'] ?? null;
        $removePhoto = ($newPhoto === null) && !empty($options['remove_photo']);
        $newResultPhoto = $options['result_photo'] ?? null;
        $removeResultPhoto = ($newResultPhoto === null) && !empty($options['remove_result_photo']);

        $sets = [];
        $hasUpdatedAt = $this->hasCol('updated_at');
        if ($newPhoto !== null) {
            $sets[] = "photo = :photo";
        } elseif ($removePhoto) {
            $sets[] = "photo = NULL";
        }

        if ($this->hasCol('result_photo')) {
            if ($newResultPhoto !== null) {
                $sets[] = "result_photo = :result_photo";
            } elseif ($removeResultPhoto) {
                $sets[] = "result_photo = NULL";
            }
        }

        if (empty($sets)) {
            return true;
        }
        if ($hasUpdatedAt) {
            $sets[] = "updated_at = :updated_at";
        }

        $query = "UPDATE fabrication_request SET " . implode(', ', $sets) . " WHERE id = :id";
        $this->db->query($query);
        if ($hasUpdatedAt) {
            $this->db->bind('updated_at', Security::nowDateTime());
        }
        if ($newPhoto !== null) {
            $this->db->bind('photo', $newPhoto);
        }
        if ($newResultPhoto !== null && $this->hasCol('result_photo')) {
            $this->db->bind('result_photo', $newResultPhoto);
        }
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $ok = $this->db->execute();

        if ($ok) {
            if (($newPhoto !== null || $removePhoto) && !empty($existing['photo']) && $existing['photo'] !== $newPhoto) {
                Security::deleteFile($existing['photo']);
            }
            if (($newResultPhoto !== null || $removeResultPhoto) && !empty($existing['result_photo']) && $existing['result_photo'] !== $newResultPhoto) {
                Security::deleteFile($existing['result_photo']);
            }
        }
        return $ok;
    }

    public function adminUpdate($id, $data, $photo = null, ?string $actorKnrp = null, array $imageOptions = [])
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return false;
        }

        $now = Security::nowDateTime();
        $month = Security::normalizeMonthLabel($data['month'] ?? ($existing['month'] ?? ''));
        $welderId = isset($data['welder_id']) && (int) $data['welder_id'] > 0 ? (int) $data['welder_id'] : null;
        $status = Security::normalizeStatus($data['status'] ?? $existing['status']) ?? $existing['status'];
        $statusChanged = ($status !== ($existing['status'] ?? ''));
        $welderChanged = ($welderId !== null && (int) ($existing['welder_id'] ?? 0) !== $welderId);

        $newPhoto = $imageOptions['photo'] ?? $photo;
        $removePhoto = ($newPhoto === null) && !empty($imageOptions['remove_photo']);
        $newResultPhoto = $imageOptions['result_photo'] ?? null;
        $removeResultPhoto = ($newResultPhoto === null) && !empty($imageOptions['remove_result_photo']);

        $sets = [
            'month = :month',
            'description = :description',
            'qty = :qty',
            'keperluan = :keperluan',
            'lokasi = :lokasi',
            'status = :status',
            'welder_id = :welder_id',
            'remark = :remark',
        ];
        $extraBinds = [];

        if ($this->hasCol('updated_at')) {
            $sets[] = 'updated_at = :updated_at';
            $extraBinds['updated_at'] = $now;
        }

        if ($statusChanged) {
            if ($this->hasCol('status_updated_at')) {
                $sets[] = 'status_updated_at = :status_updated_at';
                $extraBinds['status_updated_at'] = $now;
            }
            if ($status === 'Diverifikasi') {
                if ($this->hasCol('approve_by') && $actorKnrp !== null) {
                    $sets[] = 'approve_by = :approve_by';
                    $extraBinds['approve_by'] = $actorKnrp;
                }
                if ($this->hasCol('verified_by') && $actorKnrp !== null) {
                    $sets[] = 'verified_by = :verified_by';
                    $extraBinds['verified_by'] = $actorKnrp;
                }
                if ($this->hasCol('verified_at')) {
                    $sets[] = 'verified_at = :verified_at';
                    $extraBinds['verified_at'] = $now;
                }
            } elseif ($status === 'Ditugaskan' && $this->hasCol('assigned_at')) {
                $sets[] = 'assigned_at = :assigned_at';
                $extraBinds['assigned_at'] = $now;
            } elseif ($status === 'Dalam Proses' && $this->hasCol('started_at')) {
                $sets[] = 'started_at = :started_at';
                $extraBinds['started_at'] = $now;
            } elseif ($status === 'Selesai' && $this->hasCol('completed_at')) {
                $sets[] = 'completed_at = :completed_at';
                $extraBinds['completed_at'] = $now;
            } elseif ($status === 'Ditutup' && $this->hasCol('close_date')) {
                $sets[] = 'close_date = :close_date';
                $extraBinds['close_date'] = $now;
            }
        }
        if ($welderChanged && !($statusChanged && $status === 'Ditugaskan') && $this->hasCol('assigned_at')) {
            $sets[] = 'assigned_at = :assigned_at_welder';
            $extraBinds['assigned_at_welder'] = $now;
        }

        if ($newPhoto !== null) {
            $sets[] = 'photo = :photo';
            $extraBinds['photo'] = $newPhoto;
        } elseif ($removePhoto) {
            $sets[] = 'photo = NULL';
        }

        if ($this->hasCol('result_photo')) {
            if ($newResultPhoto !== null) {
                $sets[] = 'result_photo = :result_photo';
                $extraBinds['result_photo'] = $newResultPhoto;
            } elseif ($removeResultPhoto) {
                $sets[] = 'result_photo = NULL';
            }
        }

        $query = "UPDATE fabrication_request SET " . implode(', ', $sets) . " WHERE id = :id";

        $this->db->query($query);
        $this->db->bind('month', $month);
        $this->db->bind('description', $data['description']);
        $this->db->bind('qty', max(1, (int) $data['qty']), Database::PARAM_INT);
        $this->db->bind('keperluan', $data['keperluan']);
        $this->db->bind('lokasi', $data['lokasi']);
        $this->db->bind('status', $status);
        $this->db->bind('welder_id', $welderId, $welderId !== null ? Database::PARAM_INT : null);
        $this->db->bind('remark', $data['remark'] ?? $existing['remark']);
        foreach ($extraBinds as $key => $val) {
            $this->db->bind($key, $val);
        }

        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $ok = $this->db->execute();

        if ($ok) {
            if (($newPhoto !== null || $removePhoto) && !empty($existing['photo']) && $existing['photo'] !== $newPhoto) {
                Security::deleteFile($existing['photo']);
            }
            if (($newResultPhoto !== null || $removeResultPhoto) && !empty($existing['result_photo']) && $existing['result_photo'] !== $newResultPhoto) {
                Security::deleteFile($existing['result_photo']);
            }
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

        $this->db->query("INSERT INTO assessments (request_id, welder_id, evaluator_knrp, interest, responsibility, attitude, notes, created_at)
                          VALUES (:request_id, :welder_id, :evaluator_knrp, :interest, :responsibility, :attitude, :notes, :created_at)");
        $this->db->bind('request_id', (int) $data['request_id'], Database::PARAM_INT);
        $this->db->bind('welder_id', $welderId, Database::PARAM_INT);
        $this->db->bind('evaluator_knrp', $data['evaluator_knrp']);
        $this->db->bind('interest', $interest, Database::PARAM_INT);
        $this->db->bind('responsibility', $responsibility, Database::PARAM_INT);
        $this->db->bind('attitude', $attitude, Database::PARAM_INT);
        $this->db->bind('notes', $data['notes']);
        $this->db->bind('created_at', Security::nowDateTime());
        $ok = $this->db->execute();

        if ($ok) {
            $this->updateStatus($data['request_id'], 'Ditutup');
        }
        return $ok;
    }

    public static function enrichRow(array $row): array
    {
        $st = $row['status'] ?? 'Draft';
        $category = 'menunggu';
        if (in_array($st, ['Ditugaskan', 'Dalam Proses', 'Progress'], true)) {
            $category = 'proses';
        } elseif (in_array($st, ['Selesai', 'Ditutup', 'Approved'], true)) {
            $category = 'selesai';
        }

        $row['id'] = (int) ($row['id'] ?? 0);
        $row['qty'] = (int) ($row['qty'] ?? 1);
        $row['welder_id'] = isset($row['welder_id']) && $row['welder_id'] !== null ? (int) $row['welder_id'] : 0;
        $row['photo_url'] = Security::imageUrlOrFallback($row['photo'] ?? '', '');
        $row['result_photo_url'] = Security::imageUrlOrFallback($row['result_photo'] ?? '', '');
        $row['badge_class'] = Security::badgeClass($st);
        $row['status_category'] = $category;
        $row['can_user_edit'] = Security::canUserEdit($st);
        $row['created_at_fmt'] = Security::formatDateTime($row['created_at'] ?? null);
        $row['created_at_full'] = Security::formatDateTime($row['created_at'] ?? null, '-', true);
        $row['updated_at_fmt'] = Security::formatDateTime($row['updated_at'] ?? ($row['created_at'] ?? null));
        $row['updated_at_full'] = Security::formatDateTime($row['updated_at'] ?? ($row['created_at'] ?? null), '-', true);
        $row['status_updated_at_fmt'] = Security::formatDateTime($row['status_updated_at'] ?? ($row['updated_at'] ?? ($row['created_at'] ?? null)));
        $row['status_updated_at_full'] = Security::formatDateTime($row['status_updated_at'] ?? ($row['updated_at'] ?? ($row['created_at'] ?? null)), '-', true);
        $row['verified_at_full'] = Security::formatDateTime($row['verified_at'] ?? null, '-', true);
        $row['assigned_at_full'] = Security::formatDateTime($row['assigned_at'] ?? null, '-', true);
        $row['started_at_full'] = Security::formatDateTime($row['started_at'] ?? null, '-', true);
        $row['completed_at_full'] = Security::formatDateTime($row['completed_at'] ?? null, '-', true);
        $row['close_date_full'] = Security::formatDateTime($row['close_date'] ?? null, '-', true);
        $row['code_admin'] = 'REP-' . str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT);
        $row['code_user'] = 'REQ-' . str_pad((string) $row['id'], 4, '0', STR_PAD_LEFT);
        return $row;
    }
}

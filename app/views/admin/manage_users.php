<?php
$users = $users ?? [];
$currentKnrp = $_SESSION['knrp'] ?? '';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="mb-1 fw-bold">
            <i class="fas fa-users me-2 text-success"></i> Kelola Pengguna
        </h4>
        <p class="text-muted mb-0 small">Manajemen akun, hak akses, dan status keaktifan pengguna portal.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fas fa-user-plus"></i> Tambah Pengguna
        </button>
    </div>
</div>

<!-- Stats -->
<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= count($users) ?></span>
            <span class="stat-label">Total Pengguna</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-user-check"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= count(array_filter($users, fn($u) => ($u['status'] ?? 'aktif') === 'aktif')) ?></span>
            <span class="stat-label">Akun Aktif</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-user-shield"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= count(array_filter($users, fn($u) => ($u['role'] ?? '') === 'admin')) ?></span>
            <span class="stat-label">Administrator</span>
        </div>
    </div>
</div>

<div class="card-green">
    <div class="card-header flex-column flex-md-row align-items-start align-items-md-center gap-3">
        <div>
            <h5 class="card-title mb-1"><i class="fas fa-users"></i> Daftar Pengguna Terdaftar</h5>
            <span class="text-muted small">Total <b id="usersTotalCount"><?= count($users) ?></b> pengguna</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="filter-tabs" id="usersFilterTabs">
                <button type="button" class="filter-tab-btn active" data-filter="all">Semua</button>
                <button type="button" class="filter-tab-btn" data-filter="user">User</button>
                <button type="button" class="filter-tab-btn" data-filter="welder">Welder</button>
                <button type="button" class="filter-tab-btn" data-filter="admin">Admin</button>
            </div>
            <div class="position-relative" style="min-width: 195px;">
                <input type="text" class="form-control form-control-sm ps-4" id="searchUser" placeholder="Cari KNRP / nama..." style="border-radius: 8px;">
                <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" style="font-size: 0.78rem;"></i>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table" id="usersTable" data-custom-pagination="true">
            <thead>
                <tr>
                    <th class="ps-4" style="width: 55px;">No</th>
                    <th>No KNRP</th>
                    <th>Nama &amp; Kontak</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th>Terdaftar</th>
                    <th class="text-center pe-4" style="min-width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody id="usersTbody">
                <?php if ($users): $no = 1; foreach ($users as $user):
                    $uRole = $user['role'] ?? 'user';
                    $uStatus = $user['status'] ?? 'aktif';
                    $isSelf = ($user['knrp'] === $currentKnrp);
                    $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($user['nama']) . '&background=059669&color=fff&size=200';
                ?>
                    <tr data-knrp="<?= Security::e($user['knrp']) ?>"
                        data-status-category="<?= Security::e($uRole) ?>"
                        data-search-text="<?= Security::e(strtolower($user['knrp'] . ' ' . $user['nama'] . ' ' . ($user['email'] ?? '') . ' ' . $uRole . ' ' . $uStatus)) ?>">
                        <td class="ps-4 text-muted fw-bold row-number"><?= $no++ ?></td>
                        <td>
                            <span class="badge bg-light border text-dark fw-bold"><?= Security::e($user['knrp']) ?></span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= Security::e($avatarUrl) ?>"
                                     class="rounded-circle shadow-sm js-lightbox" alt="<?= Security::e($user['nama']) ?>"
                                     width="40" height="40"
                                     data-src="<?= Security::e($avatarUrl) ?>"
                                     data-title="<?= Security::e($user['nama']) ?>"
                                     data-subtitle="KNRP: <?= Security::e($user['knrp']) ?>"
                                     style="border: 2px solid var(--ind-border); object-fit: cover;">
                                <div class="d-flex flex-column">
                                    <span class="fw-bold"><?= Security::e($user['nama']) ?></span>
                                    <span class="text-muted small">
                                        <?= !empty($user['email']) ? Security::e($user['email']) : (!empty($user['phone']) ? Security::e($user['phone']) : 'Portal Pengguna') ?>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($uRole === 'admin'): ?>
                                <span class="badge" style="background:#fef3c7; color:#b45309;"><i class="fas fa-shield-alt me-1"></i> Admin</span>
                            <?php elseif ($uRole === 'welder'): ?>
                                <span class="badge" style="background:#dcfce7; color:#166534;"><i class="fas fa-hard-hat me-1"></i> Welder</span>
                            <?php else: ?>
                                <span class="badge" style="background:#e0e7ff; color:#4338ca;"><i class="fas fa-user me-1"></i> User</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($uStatus === 'aktif'): ?>
                                <span class="badge badge-selesai">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-draft">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted small">
                            <?= !empty($user['created_at']) ? date('d/m/Y', strtotime($user['created_at'])) : '-' ?>
                        </td>
                        <td class="text-center pe-4">
                            <div class="d-inline-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-primary edit-user-btn"
                                    data-knrp="<?= Security::e($user['knrp']) ?>"
                                    data-nama="<?= Security::e($user['nama']) ?>"
                                    data-email="<?= Security::e($user['email'] ?? '') ?>"
                                    data-phone="<?= Security::e($user['phone'] ?? '') ?>"
                                    data-role="<?= Security::e($uRole) ?>"
                                    data-status="<?= Security::e($uStatus) ?>"
                                    data-is-self="<?= $isSelf ? '1' : '0' ?>"
                                    title="Edit Pengguna">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if (!$isSelf): ?>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-<?= $uStatus === 'aktif' ? 'warning' : 'success' ?> toggle-user-status-btn"
                                        data-knrp="<?= Security::e($user['knrp']) ?>"
                                        data-status="<?= Security::e($uStatus) ?>"
                                        title="<?= $uStatus === 'aktif' ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?>">
                                        <i class="fas fa-<?= $uStatus === 'aktif' ? 'user-slash' : 'user-check' ?>"></i>
                                    </button>
                                <?php endif; ?>
                                <?php if ($uRole !== 'admin' && !$isSelf): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger delete-user-btn"
                                        data-knrp="<?= Security::e($user['knrp']) ?>"
                                        data-nama="<?= Security::e($user['nama']) ?>"
                                        title="Hapus Akun">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr class="no-data-row">
                        <td colspan="7" class="text-center py-5 text-muted">Belum ada pengguna terdaftar.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="table-pagination-nav">
        <div class="table-pagination-info" id="usersPaginationInfo">Menampilkan <b>0</b> entri</div>
        <ul class="custom-pagination" id="usersPaginationList"></ul>
    </div>
</div>

<!-- Modal Tambah Pengguna -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="addUserForm" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2 text-success"></i> Tambah Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="addUserKnrp" class="form-label">No KNRP <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="addUserKnrp" name="knrp" required maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label for="addUserNama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="addUserNama" name="nama" required maxlength="100">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label for="addUserEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="addUserEmail" name="email" maxlength="100">
                        </div>
                        <div class="col-sm-6">
                            <label for="addUserPhone" class="form-label">No. HP</label>
                            <input type="text" class="form-control" id="addUserPhone" name="phone" maxlength="20">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="addUserPassword" class="form-label">Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="addUserPassword" name="password" required minlength="8">
                        <small class="text-muted">Minimal 8 karakter.</small>
                    </div>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <label for="addUserRole" class="form-label">Peran</label>
                            <select name="role" id="addUserRole" class="form-select">
                                <option value="user">Pengguna / Pemohon</option>
                                <option value="welder">Welder</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label for="addUserStatus" class="form-label">Status</label>
                            <select name="status" id="addUserStatus" class="form-select">
                                <option value="aktif">Aktif</option>
                                <option value="non-aktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Pengguna -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="editUserForm" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="knrp" id="editUserKnrp">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fas fa-user-edit me-2 text-primary"></i> Edit Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label text-muted small">Nomor KNRP</label>
                        <div class="fw-bold" id="editUserKnrpLabel">-</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="editUserNama">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editUserNama" name="nama" required maxlength="100">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="editUserEmail">Email</label>
                            <input type="email" class="form-control" id="editUserEmail" name="email" maxlength="100">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="editUserPhone">No. HP</label>
                            <input type="text" class="form-control" id="editUserPhone" name="phone" maxlength="20">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="editUserRole">Peran</label>
                            <select name="role" id="editUserRole" class="form-select">
                                <option value="user">Pengguna / Pemohon</option>
                                <option value="welder">Welder</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="editUserStatus">Status</label>
                            <select name="status" id="editUserStatus" class="form-select">
                                <option value="aktif">Aktif</option>
                                <option value="non-aktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="editUserPassword">Reset Kata Sandi (Opsional)</label>
                        <input type="password" class="form-control" id="editUserPassword" name="password" minlength="8" placeholder="Kosongkan jika tidak diubah">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = '<?= BASEURL ?>';
    const tbody = document.getElementById('usersTbody');

    new AstoTableManager({
        tbody: '#usersTbody',
        searchInput: '#searchUser',
        filterTabs: '#usersFilterTabs .filter-tab-btn',
        paginationList: '#usersPaginationList',
        paginationInfo: '#usersPaginationInfo',
        totalCountEl: '#usersTotalCount',
        colspan: 7,
        rowsPerPage: 10
    });

    document.getElementById('addUserForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!AstoUI.validateForm(this)) return;
        const btn = this.querySelector('button[type="submit"]');
        AstoUI.setButtonLoading(btn, true, 'Menyimpan...');
        try {
            const res = await fetch(`${baseUrl}/ajax/manage_users`, { method: 'POST', body: new FormData(this) });
            const json = await res.json();
            if (json.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('addUserModal'))?.hide();
                AstoUI.toast('success', json.message);
                setTimeout(() => location.reload(), 600);
            } else {
                AstoUI.toast('error', json.message || 'Gagal menambah pengguna.');
            }
        } catch (_) {
            AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
        } finally {
            AstoUI.setButtonLoading(btn, false);
        }
    });

    tbody.addEventListener('click', async function (e) {
        const editBtn = e.target.closest('.edit-user-btn');
        if (editBtn) {
            const isSelf = editBtn.dataset.isSelf === '1';
            document.getElementById('editUserKnrp').value = editBtn.dataset.knrp || '';
            document.getElementById('editUserKnrpLabel').textContent = editBtn.dataset.knrp || '-';
            document.getElementById('editUserNama').value = editBtn.dataset.nama || '';
            document.getElementById('editUserEmail').value = editBtn.dataset.email || '';
            document.getElementById('editUserPhone').value = editBtn.dataset.phone || '';
            document.getElementById('editUserRole').value = editBtn.dataset.role || 'user';
            document.getElementById('editUserStatus').value = editBtn.dataset.status || 'aktif';
            document.getElementById('editUserPassword').value = '';
            document.getElementById('editUserRole').disabled = isSelf;
            document.getElementById('editUserStatus').disabled = isSelf;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editUserModal')).show();
            return;
        }

        const toggleBtn = e.target.closest('.toggle-user-status-btn');
        if (toggleBtn) {
            const knrp = toggleBtn.dataset.knrp;
            const current = toggleBtn.dataset.status;
            const ok = await AstoUI.confirm({
                title: current === 'aktif' ? 'Nonaktifkan Akun?' : 'Aktifkan Akun?',
                text: `Ubah status akun ${knrp}?`,
                confirmText: 'Ya, Ubah Status'
            });
            if (!ok) return;
            AstoUI.showLoading('Memperbarui Status...');
            try {
                const fd = new FormData();
                fd.append('action', 'toggle_status');
                fd.append('knrp', knrp);
                const res = await fetch(`${baseUrl}/ajax/manage_users`, { method: 'POST', body: fd });
                const json = await res.json();
                AstoUI.closeLoading();
                if (json.status === 'success') {
                    AstoUI.toast('success', json.message);
                    setTimeout(() => location.reload(), 600);
                } else {
                    AstoUI.toast('error', json.message || 'Gagal memperbarui status.');
                }
            } catch (_) {
                AstoUI.closeLoading();
                AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
            }
            return;
        }

        const delBtn = e.target.closest('.delete-user-btn');
        if (delBtn) {
            const knrp = delBtn.dataset.knrp;
            const nama = AstoUI.escapeHtml(delBtn.dataset.nama || knrp);
            const ok = await AstoUI.confirm({
                title: 'Hapus Pengguna?',
                html: `Hapus akun <b>${nama}</b> (${AstoUI.escapeHtml(knrp)}) secara permanen?`,
                confirmText: 'Ya, Hapus',
                isDanger: true
            });
            if (!ok) return;
            AstoUI.showLoading('Menghapus Pengguna...');
            try {
                const fd = new FormData();
                fd.append('action', 'delete');
                fd.append('knrp', knrp);
                const res = await fetch(`${baseUrl}/ajax/manage_users`, { method: 'POST', body: fd });
                const json = await res.json();
                AstoUI.closeLoading();
                if (json.status === 'success') {
                    AstoUI.toast('success', json.message);
                    setTimeout(() => location.reload(), 600);
                } else {
                    AstoUI.toast('error', json.message || 'Gagal menghapus pengguna.');
                }
            } catch (_) {
                AstoUI.closeLoading();
                AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
            }
        }
    });

    document.getElementById('editUserForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!AstoUI.validateForm(this)) return;
        const ok = await AstoUI.confirm({
            title: 'Simpan Perubahan Pengguna?',
            text: 'Data pengguna akan diperbarui di sistem.',
            confirmText: 'Ya, Simpan'
        });
        if (!ok) return;

        const btn = this.querySelector('button[type="submit"]');
        AstoUI.setButtonLoading(btn, true, 'Menyimpan...');
        try {
            // Ensure disabled fields still keep existing values via fallback on server
            const res = await fetch(`${baseUrl}/ajax/manage_users`, { method: 'POST', body: new FormData(this) });
            const json = await res.json();
            if (json.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('editUserModal'))?.hide();
                AstoUI.toast('success', json.message);
                setTimeout(() => location.reload(), 600);
            } else {
                AstoUI.toast('error', json.message || 'Gagal memperbarui pengguna.');
            }
        } catch (_) {
            AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
        } finally {
            AstoUI.setButtonLoading(btn, false);
        }
    });
});
</script>

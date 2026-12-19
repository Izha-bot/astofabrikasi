<?php
$welders = $welders ?? [];
$welderUsers = $welder_users ?? [];
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="mb-1 fw-bold">
            <i class="fas fa-hard-hat me-2 text-success"></i> Kelola Welder
        </h4>
        <p class="text-muted mb-0 small">Tambah, edit, aktifkan/nonaktifkan, dan kelola profil tenaga las profesional.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addWelderModal">
        <i class="fas fa-plus-circle"></i> Tambah Welder Baru
    </button>
</div>

<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-hard-hat"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= count($welders) ?></span>
            <span class="stat-label">Total Welder</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= count(array_filter($welders, fn($w) => !empty($w['is_active']))) ?></span>
            <span class="stat-label">Aktif Bekerja</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-pause-circle"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= count(array_filter($welders, fn($w) => empty($w['is_active']))) ?></span>
            <span class="stat-label">Nonaktif</span>
        </div>
    </div>
</div>

<div class="card-green">
    <div class="card-header flex-column flex-md-row align-items-start align-items-md-center gap-3">
        <div>
            <h5 class="card-title mb-1"><i class="fas fa-hard-hat"></i> Daftar Welder</h5>
            <span class="text-muted small">Total <b id="weldersTotalCount"><?= count($welders) ?></b> welder &bull; Perubahan langsung tampil di beranda</span>
        </div>
        <div class="position-relative" style="min-width: 210px;">
            <input type="text" class="form-control form-control-sm ps-4" id="searchWelder" placeholder="Cari welder..." style="border-radius: 8px;">
            <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" style="font-size: 0.78rem;"></i>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table" id="weldersTable" data-custom-pagination="true">
            <thead>
                <tr>
                    <th class="ps-4" style="width: 55px;">No</th>
                    <th>Tenaga Ahli</th>
                    <th>Akun Login Terhubung</th>
                    <th>Tugas</th>
                    <th>Status</th>
                    <th class="text-center pe-4" style="min-width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody id="weldersTbody">
                <?php if ($welders): $i = 1; foreach ($welders as $welder):
                    $fotoUrl = Security::imageUrlOrFallback($welder['foto'] ?? '', '');
                ?>
                    <tr data-id="<?= (int) $welder['id'] ?>"
                        data-search-text="<?= Security::e(strtolower($welder['nama'] . ' ' . ($welder['user_knrp'] ?? ''))) ?>">
                        <td class="ps-4 text-muted fw-bold row-number"><?= $i++ ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <?php if ($fotoUrl !== ''): ?>
                                    <img src="<?= Security::e($fotoUrl) ?>"
                                        class="table-img-thumb rounded-circle js-lightbox" alt="<?= Security::e($welder['nama']) ?>"
                                        data-src="<?= Security::e($fotoUrl) ?>"
                                        data-title="<?= Security::e($welder['nama']) ?>"
                                        data-subtitle="ID: WLD-<?= str_pad((string) $welder['id'], 4, '0', STR_PAD_LEFT) ?>">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center bg-light rounded-circle text-muted flex-shrink-0"
                                        style="width: 46px; height: 46px; border: 1.5px solid var(--ind-border);">
                                        <i class="fas fa-user" style="opacity: 0.55;"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="d-flex flex-column">
                                    <span class="fw-bold"><?= Security::e($welder['nama']) ?></span>
                                    <span class="text-muted small">WLD-<?= str_pad((string) $welder['id'], 4, '0', STR_PAD_LEFT) ?></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if (!empty($welder['user_knrp'])): ?>
                                <span class="badge bg-light border text-dark">
                                    <i class="fas fa-link text-success me-1"></i><?= Security::e($welder['user_knrp']) ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted small">Belum dihubungkan</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border"><?= (int) ($welder['total_tasks'] ?? 0) ?> Tugas</span>
                        </td>
                        <td>
                            <?php if (!empty($welder['is_active'])): ?>
                                <span class="badge badge-selesai"><i class="fas fa-check-circle me-1"></i> Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-dalam-proses"><i class="fas fa-pause-circle me-1"></i> Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center pe-4">
                            <div class="d-inline-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-primary edit-welder-btn"
                                    data-id="<?= (int) $welder['id'] ?>"
                                    data-nama="<?= Security::e($welder['nama']) ?>"
                                    data-user-id="<?= (int) ($welder['user_id'] ?? 0) ?>"
                                    data-is-active="<?= !empty($welder['is_active']) ? '1' : '0' ?>"
                                    data-foto="<?= Security::e($fotoUrl) ?>"
                                    title="Edit Welder">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button"
                                    class="btn btn-sm btn-outline-<?= !empty($welder['is_active']) ? 'warning' : 'success' ?> toggle-welder-btn"
                                    data-id="<?= (int) $welder['id'] ?>"
                                    data-nama="<?= Security::e($welder['nama']) ?>"
                                    data-active="<?= !empty($welder['is_active']) ? '1' : '0' ?>"
                                    title="<?= !empty($welder['is_active']) ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                    <i class="fas fa-<?= !empty($welder['is_active']) ? 'pause' : 'play' ?>"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger delete-welder-btn"
                                    data-id="<?= (int) $welder['id'] ?>"
                                    data-nama="<?= Security::e($welder['nama']) ?>"
                                    title="Hapus Welder">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr class="no-data-row">
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="fas fa-users-slash d-block mb-3" style="font-size: 2.5rem; opacity: 0.3;"></i>
                            <div class="fw-semibold mb-2">Belum Ada Data Welder</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="table-pagination-nav">
        <div class="table-pagination-info" id="weldersPaginationInfo">Menampilkan <b>0</b> entri</div>
        <ul class="custom-pagination" id="weldersPaginationList"></ul>
    </div>
</div>

<!-- Modal Tambah Welder -->
<div class="modal fade" id="addWelderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="addWelderForm" enctype="multipart/form-data" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2 text-success"></i> Tambah Welder Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="addWelderNama">Nama Lengkap Welder <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="addWelderNama" name="nama" required placeholder="Masukkan nama lengkap">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="addWelderUserId">Hubungkan Akun Login Welder (Opsional)</label>
                        <select class="form-select" id="addWelderUserId" name="user_id">
                            <option value="">-- Tidak Dihubungkan --</option>
                            <?php foreach ($welderUsers as $wu): ?>
                                <option value="<?= (int) $wu['id'] ?>"><?= Security::e($wu['nama'] . ' (' . $wu['knrp'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="addWelderFoto">Foto Profil (Opsional)</label>
                        <input type="file" class="form-control" id="addWelderFoto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp">
                        <div class="image-preview-box d-none" id="addWelderPreviewWrap">
                            <img src="" id="addWelderPreview" alt="Preview" class="js-lightbox" data-title="Pratinjau Foto Welder">
                            <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Tambahkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Welder -->
<div class="modal fade" id="editWelderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="editWelderForm" enctype="multipart/form-data" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editWelderId">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2 text-primary"></i> Edit Data Welder</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="editWelderNama">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editWelderNama" name="nama" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-7">
                            <label class="form-label" for="editWelderUserId">Akun Login Terhubung</label>
                            <select class="form-select" id="editWelderUserId" name="user_id">
                                <option value="">-- Tidak Dihubungkan --</option>
                                <?php foreach ($welderUsers as $wu): ?>
                                    <option value="<?= (int) $wu['id'] ?>"><?= Security::e($wu['nama'] . ' (' . $wu['knrp'] . ')') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label" for="editWelderActive">Status</label>
                            <select class="form-select" id="editWelderActive" name="is_active">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="editWelderFoto">Ganti Foto (Opsional)</label>
                        <input type="file" class="form-control" id="editWelderFoto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp">
                        <div class="image-preview-box d-none" id="editWelderPreviewWrap">
                            <img src="" id="editWelderPreview" alt="Preview" class="js-lightbox" data-title="Foto Welder">
                            <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                        </div>
                        <div class="form-check mt-2 d-none" id="editWelderRemoveFotoWrap">
                            <input class="form-check-input" type="checkbox" id="editWelderRemoveFoto" name="remove_foto" value="1">
                            <label class="form-check-label small text-danger" for="editWelderRemoveFoto">Hapus foto welder saat disimpan</label>
                        </div>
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
    const tbody = document.getElementById('weldersTbody');

    new AstoTableManager({
        tbody: '#weldersTbody',
        searchInput: '#searchWelder',
        paginationList: '#weldersPaginationList',
        paginationInfo: '#weldersPaginationInfo',
        totalCountEl: '#weldersTotalCount',
        colspan: 6,
        rowsPerPage: 10
    });

    AstoUI.bindImagePreview('#addWelderFoto', '#addWelderPreview', '#addWelderPreviewWrap');
    AstoUI.bindImagePreview('#editWelderFoto', '#editWelderPreview', '#editWelderPreviewWrap');

    document.getElementById('addWelderForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!AstoUI.validateForm(this)) return;
        const btn = this.querySelector('button[type="submit"]');
        AstoUI.setButtonLoading(btn, true, 'Menambahkan...');
        try {
            const res = await fetch(`${baseUrl}/ajax/manage_welders`, { method: 'POST', body: new FormData(this) });
            const json = await res.json();
            if (json.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('addWelderModal'))?.hide();
                AstoUI.toast('success', json.message);
                setTimeout(() => location.reload(), 600);
            } else {
                AstoUI.toast('error', json.message || 'Gagal menambah welder.');
            }
        } catch (_) {
            AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
        } finally {
            AstoUI.setButtonLoading(btn, false);
        }
    });

    tbody.addEventListener('click', async function (e) {
        const editBtn = e.target.closest('.edit-welder-btn');
        if (editBtn) {
            document.getElementById('editWelderId').value = editBtn.dataset.id || '';
            document.getElementById('editWelderNama').value = editBtn.dataset.nama || '';
            document.getElementById('editWelderUserId').value = editBtn.dataset.userId || '';
            document.getElementById('editWelderActive').value = editBtn.dataset.isActive || '1';
            const fotoInput = document.getElementById('editWelderFoto');
            const remWrap = document.getElementById('editWelderRemoveFotoWrap');
            const remCheck = document.getElementById('editWelderRemoveFoto');
            if (fotoInput) fotoInput.value = '';
            if (remCheck) remCheck.checked = false;

            const prevImg = document.getElementById('editWelderPreview');
            const prevWrap = document.getElementById('editWelderPreviewWrap');
            if (editBtn.dataset.foto) {
                prevImg.src = editBtn.dataset.foto;
                prevImg.dataset.src = editBtn.dataset.foto;
                prevImg.dataset.existingSrc = editBtn.dataset.foto;
                prevImg.dataset.hasExisting = '1';
                prevWrap.classList.remove('d-none');
                remWrap?.classList.remove('d-none');
            } else {
                prevImg.src = '';
                delete prevImg.dataset.existingSrc;
                delete prevImg.dataset.hasExisting;
                prevWrap.classList.add('d-none');
                remWrap?.classList.add('d-none');
            }
            if (fotoInput && remCheck && !fotoInput.dataset.removeSyncBound) {
                fotoInput.dataset.removeSyncBound = '1';
                fotoInput.addEventListener('change', function () {
                    if (this.files && this.files.length > 0) remCheck.checked = false;
                });
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editWelderModal')).show();
            return;
        }

        const toggleBtn = e.target.closest('.toggle-welder-btn');
        if (toggleBtn) {
            const isActive = toggleBtn.dataset.active === '1';
            const ok = await AstoUI.confirm({
                title: isActive ? 'Nonaktifkan Welder?' : 'Aktifkan Welder?',
                text: `Ubah status ketersediaan ${toggleBtn.dataset.nama}?`,
                confirmText: 'Ya, Ubah'
            });
            if (!ok) return;
            AstoUI.showLoading('Memperbarui Status...');
            try {
                const fd = new FormData();
                fd.append('action', 'toggle');
                fd.append('id', toggleBtn.dataset.id);
                const res = await fetch(`${baseUrl}/ajax/manage_welders`, { method: 'POST', body: fd });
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

        const delBtn = e.target.closest('.delete-welder-btn');
        if (delBtn) {
            const ok = await AstoUI.confirm({
                title: 'Hapus Welder?',
                html: `Hapus data welder <b>${AstoUI.escapeHtml(delBtn.dataset.nama)}</b>?`,
                confirmText: 'Ya, Hapus',
                isDanger: true
            });
            if (!ok) return;
            AstoUI.showLoading('Menghapus Welder...');
            try {
                const fd = new FormData();
                fd.append('action', 'delete');
                fd.append('id', delBtn.dataset.id);
                const res = await fetch(`${baseUrl}/ajax/manage_welders`, { method: 'POST', body: fd });
                const json = await res.json();
                AstoUI.closeLoading();
                if (json.status === 'success') {
                    AstoUI.toast('success', json.message);
                    setTimeout(() => location.reload(), 600);
                } else {
                    AstoUI.toast('error', json.message || 'Gagal menghapus welder.');
                }
            } catch (_) {
                AstoUI.closeLoading();
                AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
            }
        }
    });

    document.getElementById('editWelderForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!AstoUI.validateForm(this)) return;
        const ok = await AstoUI.confirm({
            title: 'Simpan Perubahan Welder?',
            text: 'Perubahan data welder akan langsung diperbarui di portal.',
            confirmText: 'Ya, Simpan'
        });
        if (!ok) return;

        const btn = this.querySelector('button[type="submit"]');
        AstoUI.setButtonLoading(btn, true, 'Menyimpan...');
        try {
            const res = await fetch(`${baseUrl}/ajax/manage_welders`, { method: 'POST', body: new FormData(this) });
            const json = await res.json();
            if (json.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('editWelderModal'))?.hide();
                AstoUI.toast('success', json.message);
                setTimeout(() => location.reload(), 600);
            } else {
                AstoUI.toast('error', json.message || 'Gagal memperbarui welder.');
            }
        } catch (_) {
            AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
        } finally {
            AstoUI.setButtonLoading(btn, false);
        }
    });
});
</script>

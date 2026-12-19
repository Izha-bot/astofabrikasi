<?php
$newsList = $news_list ?? [];
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="mb-1 fw-bold">
            <i class="far fa-newspaper me-2 text-success"></i> Kelola Berita &amp; Informasi
        </h4>
        <p class="text-muted mb-0 small">Berita berstatus Published otomatis tampil di halaman utama portal.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNewsModal">
        <i class="fas fa-plus-circle"></i> Tambah Berita
    </button>
</div>

<div class="card-green">
    <div class="card-header flex-column flex-md-row align-items-start align-items-md-center gap-3">
        <div>
            <h5 class="card-title mb-1"><i class="fas fa-newspaper"></i> Daftar Berita</h5>
            <span class="text-muted small">Total <b id="newsTotalCount"><?= count($newsList) ?></b> artikel &bull; Klik thumbnail untuk memperbesar</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="filter-tabs" id="newsFilterTabs">
                <button type="button" class="filter-tab-btn active" data-filter="all">Semua</button>
                <button type="button" class="filter-tab-btn" data-filter="Published">Published</button>
                <button type="button" class="filter-tab-btn" data-filter="Draft">Draft</button>
            </div>
            <div class="position-relative" style="min-width: 195px;">
                <input type="text" id="searchNews" class="form-control form-control-sm ps-4" placeholder="Cari berita..." style="border-radius: 8px;">
                <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" style="font-size: 0.78rem;"></i>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table" id="newsTable" data-custom-pagination="true">
            <thead>
                <tr>
                    <th class="ps-4" style="width: 55px;">No</th>
                    <th style="width: 90px;">Thumbnail</th>
                    <th>Judul &amp; Tanggal</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th class="text-center pe-4" style="min-width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody id="newsTbody">
                <?php if (!empty($newsList)): $no = 1; foreach ($newsList as $news):
                    $thumbUrl = Security::imageUrlOrFallback($news['thumbnail'] ?? '', '');
                    $nStatus = $news['status'] ?? 'Draft';
                ?>
                    <tr data-id="<?= (int) $news['id'] ?>"
                        data-status-category="<?= Security::e($nStatus) ?>"
                        data-search-text="<?= Security::e(strtolower(($news['title'] ?? '') . ' ' . ($news['category'] ?? '') . ' ' . $nStatus)) ?>">
                        <td class="ps-4 text-muted fw-bold row-number"><?= $no++ ?></td>
                        <td>
                            <?php if ($thumbUrl !== ''): ?>
                                <img src="<?= Security::e($thumbUrl) ?>" alt="<?= Security::e($news['title']) ?>"
                                    class="table-img-thumb js-lightbox"
                                    style="width: 68px; height: 48px;"
                                    data-src="<?= Security::e($thumbUrl) ?>"
                                    data-title="<?= Security::e($news['title']) ?>"
                                    data-subtitle="<?= Security::e($news['category'] ?: 'Berita') ?>">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center text-muted border"
                                    style="width: 68px; height: 48px; border-radius: 10px;">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-bold"><?= Security::e($news['title']) ?></div>
                            <small class="text-muted">
                                <i class="far fa-clock me-1"></i><?= !empty($news['created_at']) ? date('d/m/Y H:i', strtotime($news['created_at'])) : '-' ?>
                            </small>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border"><?= Security::e($news['category'] ?: 'Umum') ?></span>
                        </td>
                        <td>
                            <span class="badge <?= $nStatus === 'Published' ? 'badge-selesai' : 'badge-draft' ?>">
                                <?= Security::e($nStatus) ?>
                            </span>
                        </td>
                        <td class="text-center pe-4">
                            <div class="d-inline-flex gap-1">
                                <?php if ($nStatus === 'Published'): ?>
                                    <a href="<?= BASEURL ?>/news/read/<?= urlencode($news['slug']) ?>" target="_blank" rel="noopener"
                                        class="btn btn-sm btn-outline-success" title="Lihat di Portal">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                <?php endif; ?>
                                <button type="button" class="btn btn-sm btn-outline-primary edit-news-btn"
                                    data-id="<?= (int) $news['id'] ?>"
                                    data-title="<?= Security::e($news['title']) ?>"
                                    data-category="<?= Security::e($news['category'] ?? '') ?>"
                                    data-summary="<?= Security::e($news['summary'] ?? '') ?>"
                                    data-content="<?= Security::e($news['content'] ?? '') ?>"
                                    data-status="<?= Security::e($nStatus) ?>"
                                    data-thumbnail="<?= Security::e($thumbUrl) ?>"
                                    title="Edit Berita">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger delete-news-btn"
                                    data-id="<?= (int) $news['id'] ?>"
                                    data-title="<?= Security::e($news['title']) ?>"
                                    title="Hapus Berita">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr class="no-data-row">
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="far fa-folder-open mb-3 d-block" style="font-size: 2.5rem; opacity: 0.3;"></i>
                            <div class="fw-semibold">Belum ada berita</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="table-pagination-nav">
        <div class="table-pagination-info" id="newsPaginationInfo">Menampilkan <b>0</b> entri</div>
        <ul class="custom-pagination" id="newsPaginationList"></ul>
    </div>
</div>

<!-- Modal Tambah Berita -->
<div class="modal fade" id="addNewsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2 text-success"></i> Tambah Berita Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="addNewsForm" enctype="multipart/form-data" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="add_news_title">Judul Berita <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="add_news_title" name="title" required maxlength="255">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="add_news_category">Kategori <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="add_news_category" name="category" placeholder="Misal: K3, Pengumuman, Proyek" required maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="add_news_status">Status</label>
                            <select class="form-select" id="add_news_status" name="status">
                                <option value="Draft">Draft</option>
                                <option value="Published" selected>Published</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="add_news_thumb">Thumbnail / Gambar (Opsional)</label>
                        <input type="file" class="form-control" id="add_news_thumb" name="thumbnail" accept="image/jpeg,image/png,image/gif,image/webp">
                        <small class="text-muted">Format JPG, PNG, GIF, atau WEBP maksimal 5 MB.</small>
                        <div class="image-preview-box d-none" id="addNewsThumbWrap">
                            <img src="" id="addNewsThumbPreview" alt="Preview" class="js-lightbox" data-title="Pratinjau Thumbnail Berita">
                            <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="add_news_summary">Ringkasan Singkat</label>
                        <textarea class="form-control" id="add_news_summary" name="summary" rows="2" maxlength="400" placeholder="Ringkasan yang tampil di kartu halaman depan..."></textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="add_news_content">Isi Konten Berita <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="add_news_content" name="content" rows="5" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Berita</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Berita -->
<div class="modal fade" id="editNewsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2 text-primary"></i> Edit Berita</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="editNewsForm" enctype="multipart/form-data" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="edit_title">Judul Berita <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" id="edit_title" required maxlength="255">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="edit_category">Kategori <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="category" id="edit_category" required maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="edit_status">Status</label>
                            <select class="form-select" name="status" id="edit_status">
                                <option value="Draft">Draft</option>
                                <option value="Published">Published</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="edit_thumb">Ganti Thumbnail (Opsional)</label>
                        <input type="file" class="form-control" id="edit_thumb" name="thumbnail" accept="image/jpeg,image/png,image/gif,image/webp">
                        <div class="image-preview-box d-none" id="editNewsThumbWrap">
                            <img src="" id="editNewsThumbPreview" alt="Preview" class="js-lightbox" data-title="Thumbnail Berita">
                            <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                        </div>
                        <div class="form-check mt-2 d-none" id="editNewsRemoveThumbWrap">
                            <input class="form-check-input" type="checkbox" id="edit_remove_thumbnail" name="remove_thumbnail" value="1">
                            <label class="form-check-label small text-danger" for="edit_remove_thumbnail">Hapus thumbnail saat disimpan</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="edit_summary">Ringkasan Singkat</label>
                        <textarea class="form-control" name="summary" id="edit_summary" rows="2" maxlength="400"></textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="edit_content">Isi Konten Berita <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="content" id="edit_content" rows="5" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Perbarui Berita</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = '<?= BASEURL ?>';
    const tbody = document.getElementById('newsTbody');

    new AstoTableManager({
        tbody: '#newsTbody',
        searchInput: '#searchNews',
        filterTabs: '#newsFilterTabs .filter-tab-btn',
        paginationList: '#newsPaginationList',
        paginationInfo: '#newsPaginationInfo',
        totalCountEl: '#newsTotalCount',
        colspan: 6,
        rowsPerPage: 10
    });

    AstoUI.bindImagePreview('#add_news_thumb', '#addNewsThumbPreview', '#addNewsThumbWrap');
    AstoUI.bindImagePreview('#edit_thumb', '#editNewsThumbPreview', '#editNewsThumbWrap');

    document.getElementById('addNewsForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!AstoUI.validateForm(this)) return;
        const btn = this.querySelector('button[type="submit"]');
        AstoUI.setButtonLoading(btn, true, 'Menyimpan...');
        try {
            const res = await fetch(`${baseUrl}/ajax/manage_news`, { method: 'POST', body: new FormData(this) });
            const json = await res.json();
            if (json.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('addNewsModal'))?.hide();
                AstoUI.toast('success', json.message);
                setTimeout(() => location.reload(), 650);
            } else {
                AstoUI.toast('error', json.message || 'Gagal menambah berita.');
            }
        } catch (_) {
            AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
        } finally {
            AstoUI.setButtonLoading(btn, false);
        }
    });

    tbody.addEventListener('click', async function (e) {
        const editBtn = e.target.closest('.edit-news-btn');
        if (editBtn) {
            document.getElementById('edit_id').value = editBtn.dataset.id || '';
            document.getElementById('edit_title').value = editBtn.dataset.title || '';
            document.getElementById('edit_category').value = editBtn.dataset.category || '';
            document.getElementById('edit_summary').value = editBtn.dataset.summary || '';
            document.getElementById('edit_content').value = editBtn.dataset.content || '';
            document.getElementById('edit_status').value = editBtn.dataset.status || 'Draft';
            const thumbInput = document.getElementById('edit_thumb');
            const remWrap = document.getElementById('editNewsRemoveThumbWrap');
            const remCheck = document.getElementById('edit_remove_thumbnail');
            if (thumbInput) thumbInput.value = '';
            if (remCheck) remCheck.checked = false;

            const prevImg = document.getElementById('editNewsThumbPreview');
            const prevWrap = document.getElementById('editNewsThumbWrap');
            if (editBtn.dataset.thumbnail) {
                prevImg.src = editBtn.dataset.thumbnail;
                prevImg.dataset.src = editBtn.dataset.thumbnail;
                prevImg.dataset.existingSrc = editBtn.dataset.thumbnail;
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
            if (thumbInput && remCheck && !thumbInput.dataset.removeSyncBound) {
                thumbInput.dataset.removeSyncBound = '1';
                thumbInput.addEventListener('change', function () {
                    if (this.files && this.files.length > 0) remCheck.checked = false;
                });
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editNewsModal')).show();
            return;
        }

        const delBtn = e.target.closest('.delete-news-btn');
        if (delBtn) {
            const ok = await AstoUI.confirm({
                title: 'Hapus Berita?',
                html: `Hapus artikel <b>${AstoUI.escapeHtml(delBtn.dataset.title)}</b> secara permanen?`,
                confirmText: 'Ya, Hapus!',
                isDanger: true
            });
            if (!ok) return;
            AstoUI.showLoading('Menghapus Berita...');
            try {
                const fd = new FormData();
                fd.append('action', 'delete');
                fd.append('id', delBtn.dataset.id);
                const res = await fetch(`${baseUrl}/ajax/manage_news`, { method: 'POST', body: fd });
                const json = await res.json();
                AstoUI.closeLoading();
                if (json.status === 'success') {
                    AstoUI.toast('success', json.message);
                    setTimeout(() => location.reload(), 650);
                } else {
                    AstoUI.toast('error', json.message || 'Gagal menghapus berita.');
                }
            } catch (_) {
                AstoUI.closeLoading();
                AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
            }
        }
    });

    document.getElementById('editNewsForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!AstoUI.validateForm(this)) return;
        const ok = await AstoUI.confirm({
            title: 'Simpan Perubahan Berita?',
            text: 'Perubahan berita akan segera diperbarui pada portal.',
            confirmText: 'Ya, Perbarui'
        });
        if (!ok) return;

        const btn = this.querySelector('button[type="submit"]');
        AstoUI.setButtonLoading(btn, true, 'Mengupdate...');
        try {
            const res = await fetch(`${baseUrl}/ajax/manage_news`, { method: 'POST', body: new FormData(this) });
            const json = await res.json();
            if (json.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('editNewsModal'))?.hide();
                AstoUI.toast('success', json.message);
                setTimeout(() => location.reload(), 650);
            } else {
                AstoUI.toast('error', json.message || 'Gagal memperbarui berita.');
            }
        } catch (_) {
            AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
        } finally {
            AstoUI.setButtonLoading(btn, false);
        }
    });
});
</script>

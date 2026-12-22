<div class="row justify-content-center">
    <div class="col-lg-8 col-md-10">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Formulir Permohonan Fabrikasi</h4>
                <p class="text-muted small mb-0">Lengkapi data di bawah ini untuk mengajukan permohonan baru.</p>
            </div>
            <a href="<?= BASEURL ?>/dashboard" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= Security::e($message_type ?: 'danger') ?> alert-dismissible fade show rounded-3 small mb-4" role="alert">
                <i class="fas <?= ($message_type ?? '') === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> me-2"></i>
                <span><?= Security::e($message) ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <div class="card-green">
            <div class="card-header">
                <h6 class="m-0 card-title"><i class="fas fa-clipboard-list me-1"></i> Detail Permohonan Pekerjaan</h6>
            </div>
            <div class="card-body p-4">
                <form action="<?= BASEURL ?>/dashboard/form" method="POST" enctype="multipart/form-data" id="createRequestForm" novalidate>
                    <?= Security::field() ?>
                    <input type="hidden" name="action" value="create">

                    <div class="auto-time-banner mb-3">
                        <span><i class="fas fa-magic me-1"></i> Tanggal &amp; waktu pengajuan tercatat otomatis hingga detik (tanpa input manual):</span>
                        <strong data-live-clock="true"><?= Security::formatDateTime(Security::nowDateTime(), '-', true) ?></strong>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="month" class="form-label">Periode Bulan <span class="text-muted fw-normal">(Otomatis)</span></label>
                            <input type="text" class="form-control bg-light" id="month" name="month" value="<?= Security::e(Security::currentMonthLabel()) ?>" readonly>
                            <div class="form-text small">Ditentukan otomatis oleh sistem saat laporan dikirim.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="qty" class="form-label">Kuantitas (Qty) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="qty" name="qty" min="1" value="1" required>
                            <div class="invalid-feedback">Kuantitas minimal 1 unit.</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi Pekerjaan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="description" name="description" rows="4"
                            placeholder="Jelaskan detail fabrikasi atau perbaikan yang dibutuhkan..." required></textarea>
                        <div class="invalid-feedback">Deskripsi pekerjaan wajib diisi.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="keperluan" class="form-label">Keperluan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="keperluan" name="keperluan"
                                placeholder="Contoh: Perbaikan Bucket Excavator" required>
                            <div class="invalid-feedback">Keperluan wajib diisi.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="lokasi" class="form-label">Lokasi Pekerjaan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="lokasi" name="lokasi"
                                placeholder="Contoh: Workshop Pit Barat" required>
                            <div class="invalid-feedback">Lokasi pekerjaan wajib diisi.</div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="photo" class="form-label">Lampiran Foto Referensi <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input class="form-control" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/gif,image/webp">
                        <div class="form-text mt-1"><i class="fas fa-info-circle me-1 text-success"></i> Format JPG, PNG, GIF, atau WEBP maksimal 5 MB.</div>
                        <div class="image-preview-box d-none" id="formPhotoPreviewWrap">
                            <img src="" id="formPhotoPreview" alt="Preview" class="js-lightbox" data-title="Pratinjau Foto Permohonan">
                            <span class="small text-muted">Klik gambar untuk memperbesar pratinjau.</span>
                        </div>
                    </div>

                    <div class="alert alert-warning border-0 small d-flex align-items-center gap-2 mb-4" style="border-radius: 12px;">
                        <i class="fas fa-exclamation-triangle fs-5"></i>
                        <span>Pastikan seluruh data permohonan sudah benar sebelum diajukan ke administrator.</span>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="<?= BASEURL ?>/dashboard" class="btn btn-outline-secondary px-4">Batal</a>
                        <button type="submit" class="btn btn-primary px-4" id="btnSubmitCreate">
                            <i class="fas fa-paper-plane"></i> Ajukan Permohonan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    AstoUI.bindImagePreview('#photo', '#formPhotoPreview', '#formPhotoPreviewWrap');

    const form = document.getElementById('createRequestForm');
    form?.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!AstoUI.validateForm(form)) return;
        const ok = await AstoUI.confirm({
            title: 'Ajukan Permohonan?',
            text: 'Permohonan fabrikasi akan dikirim ke administrator untuk diverifikasi.',
            confirmText: 'Ya, Ajukan'
        });
        if (!ok) return;
        AstoUI.setButtonLoading(document.getElementById('btnSubmitCreate'), true, 'Mengirim...');
        window.AstoLiveSync?.broadcastGlobal();
        form.submit();
    });
});
</script>

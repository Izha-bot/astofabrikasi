<?php
$activeWelders = $activeWelders ?? [];
?>
<!-- Modal Detail Laporan Admin -->
<div class="modal fade" id="adminDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-file-invoice me-2 text-success"></i> Detail Permohonan <span id="detailReqCode" class="text-muted fs-6 ms-1"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-md-5 d-none" id="detailReqImagesCol">
                        <div class="d-flex flex-column gap-3">
                            <div class="d-none" id="detailReqPhotoWrap">
                                <span class="badge bg-light text-dark border mb-1"><i class="fas fa-clipboard-list text-primary me-1"></i> Foto Request</span>
                                <img src="" id="detailReqPhoto" alt="Foto Request"
                                    class="img-fluid rounded-3 border js-lightbox w-100"
                                    style="max-height: 210px; object-fit: cover;" title="Klik untuk memperbesar">
                            </div>
                            <div class="d-none" id="detailReqResultPhotoWrap">
                                <span class="badge bg-light text-success border mb-1"><i class="fas fa-check-circle text-success me-1"></i> Foto Hasil Pengerjaan</span>
                                <img src="" id="detailReqResultPhoto" alt="Foto Hasil Pengerjaan"
                                    class="img-fluid rounded-3 border js-lightbox w-100"
                                    style="max-height: 210px; object-fit: cover;" title="Klik untuk memperbesar">
                            </div>
                            <small class="text-muted text-center"><i class="fas fa-search-plus me-1"></i> Klik foto untuk memperbesar</small>
                        </div>
                    </div>
                    <div class="col">
                        <dl class="row mb-0" style="font-size: 0.92rem;">
                            <dt class="col-sm-4 text-muted mb-2">Pemohon</dt>
                            <dd class="col-sm-8 fw-semibold mb-2" id="detailReqUser">-</dd>

                            <dt class="col-sm-4 text-muted mb-2">Deskripsi</dt>
                            <dd class="col-sm-8 fw-semibold mb-2" id="detailReqDesc">-</dd>

                            <dt class="col-sm-4 text-muted mb-2">Bulan / Jumlah</dt>
                            <dd class="col-sm-8 mb-2"><span id="detailReqMonth">-</span> &bull; <span id="detailReqQty">-</span></dd>

                            <dt class="col-sm-4 text-muted mb-2">Keperluan</dt>
                            <dd class="col-sm-8 mb-2" id="detailReqKeperluan">-</dd>

                            <dt class="col-sm-4 text-muted mb-2">Lokasi Area</dt>
                            <dd class="col-sm-8 mb-2" id="detailReqLokasi">-</dd>

                            <dt class="col-sm-4 text-muted mb-2">Welder</dt>
                            <dd class="col-sm-8 mb-2" id="detailReqWelder">-</dd>

                            <dt class="col-sm-4 text-muted mb-2">Status</dt>
                            <dd class="col-sm-8 mb-2"><span class="badge bg-light text-dark border" id="detailReqStatus">-</span></dd>

                            <dt class="col-sm-4 text-muted mb-2">Catatan / Remark</dt>
                            <dd class="col-sm-8 mb-2" id="detailReqRemark">-</dd>

                            <div class="col-12 mt-2 d-none" id="detailReqAssessmentWrap">
                                <div class="p-3 rounded-3 bg-success bg-opacity-10 border border-success border-opacity-25">
                                    <div class="small fw-bold text-success mb-1"><i class="fas fa-star me-1"></i> Penilaian Kinerja Welder</div>
                                    <div class="small text-dark" id="detailReqAssessment"></div>
                                </div>
                            </div>
                        </dl>
                    </div>
                </div>

                <hr class="my-3">
                <div class="mb-3">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">
                        <i class="far fa-clock me-1 text-success"></i> Timeline Waktu Otomatis (WIB)
                    </h6>
                    <div class="ts-grid" id="detailReqTimelineGrid"></div>
                </div>
                <div>
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">
                        <i class="fas fa-history me-1 text-primary"></i> Riwayat Aktivitas CRUD &amp; Status
                    </h6>
                    <div class="audit-timeline" id="detailReqAuditLogs">
                        <div class="small text-muted fst-italic">Memuat riwayat...</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Update Status -->
<div class="modal fade" id="updateStatusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-sync-alt me-2 text-success"></i> Update Status Permohonan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="updateStatusForm" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="id" id="statusReportId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label text-muted small">Deskripsi Permohonan</label>
                        <p class="fw-semibold mb-0 p-2 bg-light rounded border" id="statusReportDesc">-</p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="statusSelect">Pilih Status Baru <span class="text-danger">*</span></label>
                        <select name="status" id="statusSelect" class="form-select" required>
                            <?php foreach (Security::allowedStatuses() as $stOpt): ?>
                                <option value="<?= Security::e($stOpt) ?>"><?= Security::e($stOpt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="statusRemark">Catatan / Remark (Opsional)</label>
                        <textarea class="form-control" name="remark" id="statusRemark" rows="2" placeholder="Tambahkan catatan pengerjaan atau verifikasi..."></textarea>
                    </div>
                    <div class="auto-time-banner mt-3">
                        <span><i class="far fa-clock me-1"></i> Waktu perubahan status otomatis:</span>
                        <strong data-live-clock="true"><?= Security::formatDateTime(Security::nowDateTime(), '-', true) ?></strong>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tugaskan Welder -->
<div class="modal fade" id="assignWelderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-hard-hat me-2 text-primary"></i> Tugaskan Juru Las (Welder)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="assignWelderForm" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="assign_welder">
                <input type="hidden" name="id" id="assignReportId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label text-muted small">Deskripsi Permohonan</label>
                        <p class="fw-semibold mb-0 p-2 bg-light rounded border" id="assignReportDesc">-</p>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="welderSelect">Pilih Welder Aktif <span class="text-danger">*</span></label>
                        <select name="welder_id" id="welderSelect" class="form-select" required>
                            <option value="">-- Pilih Juru Las --</option>
                            <?php foreach ($activeWelders as $w): ?>
                                <option value="<?= (int) $w['id'] ?>"><?= Security::e($w['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Silakan pilih welder terlebih dahulu.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check me-1"></i> Tugaskan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Laporan -->
<div class="modal fade" id="addReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-plus-circle me-2 text-success"></i> Tambah Laporan Fabrikasi Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="addReportForm" enctype="multipart/form-data" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="auto-time-banner mb-3">
                        <span><i class="fas fa-magic me-1"></i> Tanggal &amp; waktu tercatat otomatis (tanpa input manual):</span>
                        <strong data-live-clock="true"><?= Security::formatDateTime(Security::nowDateTime(), '-', true) ?></strong>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="addMonth">Periode Bulan <span class="text-muted fw-normal">(Otomatis)</span></label>
                            <input type="text" class="form-control" id="addMonth" name="month" value="<?= Security::e(Security::currentMonthLabel()) ?>" placeholder="Otomatis: <?= Security::e(Security::currentMonthLabel()) ?>">
                            <div class="form-text small">Terisi otomatis sesuai waktu saat ini.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="addQty">Jumlah (Qty) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="addQty" name="qty" min="1" value="1" required>
                            <div class="invalid-feedback">Kuantitas minimal 1.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="addStatus">Status Awal</label>
                            <select class="form-select" id="addStatus" name="status">
                                <?php foreach (Security::allowedStatuses() as $stOpt): ?>
                                    <option value="<?= Security::e($stOpt) ?>" <?= $stOpt === 'Diajukan' ? 'selected' : '' ?>><?= Security::e($stOpt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="addWelderId">Welder (Opsional)</label>
                            <select class="form-select" id="addWelderId" name="welder_id">
                                <option value="">-- Belum Ditugaskan --</option>
                                <?php foreach ($activeWelders as $w): ?>
                                    <option value="<?= (int) $w['id'] ?>"><?= Security::e($w['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="addDescription">Deskripsi Kerusakan / Pekerjaan <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="addDescription" name="description" rows="2" placeholder="Jelaskan jenis kerusakan atau bagian yang membutuhkan pengelasan..." required></textarea>
                            <div class="invalid-feedback">Deskripsi pekerjaan wajib diisi.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="addKeperluan">Keperluan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="addKeperluan" name="keperluan" placeholder="Misal: Perbaikan Rangka Truk" required>
                            <div class="invalid-feedback">Keperluan wajib diisi.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="addLokasi">Lokasi Area <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="addLokasi" name="lokasi" placeholder="Misal: Workshop Area B" required>
                            <div class="invalid-feedback">Lokasi area wajib diisi.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="addRemark">Catatan / Remark (Opsional)</label>
                            <input type="text" class="form-control" id="addRemark" name="remark" placeholder="Catatan tambahan...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="addFoto">Foto Request (Opsional)</label>
                            <input type="file" class="form-control" id="addFoto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp">
                            <small class="text-muted">Format JPG, PNG, GIF, atau WEBP maks. 5 MB.</small>
                            <div class="image-preview-box d-none" id="addFotoPreviewWrap">
                                <img src="" id="addFotoPreview" alt="Preview Foto Request" class="js-lightbox" data-title="Pratinjau Foto Request">
                                <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="addResultFoto">Foto Hasil Pengerjaan (Opsional)</label>
                            <input type="file" class="form-control" id="addResultFoto" name="result_photo" accept="image/jpeg,image/png,image/gif,image/webp">
                            <small class="text-muted">Format JPG, PNG, GIF, atau WEBP maks. 5 MB.</small>
                            <div class="image-preview-box d-none" id="addResultFotoPreviewWrap">
                                <img src="" id="addResultFotoPreview" alt="Preview Foto Hasil" class="js-lightbox" data-title="Pratinjau Foto Hasil Pengerjaan">
                                <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Laporan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Laporan -->
<div class="modal fade" id="editReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-edit me-2 text-info"></i> Edit Laporan Fabrikasi
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="editReportForm" enctype="multipart/form-data" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editReportId">
                <div class="modal-body">
                    <div class="auto-time-banner mb-3">
                        <div>
                            <div class="small">Dibuat: <strong id="editCreatedAtDisplay">-</strong></div>
                            <div class="small">Terakhir diperbarui: <strong id="editUpdatedAtDisplay">-</strong></div>
                        </div>
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Update waktu otomatis saat disimpan</span>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="editMonth">Periode Bulan</label>
                            <input type="text" class="form-control" id="editMonth" name="month" placeholder="Otomatis jika dikosongkan">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="editQty">Jumlah (Qty) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="editQty" name="qty" min="1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="editStatus">Status</label>
                            <select class="form-select" id="editStatus" name="status">
                                <?php foreach (Security::allowedStatuses() as $stOpt): ?>
                                    <option value="<?= Security::e($stOpt) ?>"><?= Security::e($stOpt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="editWelderId">Welder</label>
                            <select class="form-select" id="editWelderId" name="welder_id">
                                <option value="">-- Belum Ditugaskan --</option>
                                <?php foreach ($activeWelders as $w): ?>
                                    <option value="<?= (int) $w['id'] ?>"><?= Security::e($w['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="editDescription">Deskripsi Kerusakan <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="editDescription" name="description" rows="2" required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="editKeperluan">Keperluan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="editKeperluan" name="keperluan" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="editLokasi">Lokasi Area <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="editLokasi" name="lokasi" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="editRemark">Catatan / Remark</label>
                            <input type="text" class="form-control" id="editRemark" name="remark" placeholder="Catatan tambahan...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="editFoto">Foto Request (Opsional)</label>
                            <input type="file" class="form-control" id="editFoto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp">
                            <div class="image-preview-box d-none" id="editFotoPreviewWrap">
                                <img src="" id="editFotoPreview" alt="Preview Foto Request" class="js-lightbox" data-title="Foto Request">
                                <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                            </div>
                            <div class="form-check mt-2 d-none" id="editRemovePhotoWrap">
                                <input class="form-check-input" type="checkbox" id="editRemovePhoto" name="remove_photo" value="1">
                                <label class="form-check-label small text-danger" for="editRemovePhoto">Hapus foto Request saat disimpan</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="editResultFoto">Foto Hasil Pengerjaan (Opsional)</label>
                            <input type="file" class="form-control" id="editResultFoto" name="result_photo" accept="image/jpeg,image/png,image/gif,image/webp">
                            <div class="image-preview-box d-none" id="editResultFotoPreviewWrap">
                                <img src="" id="editResultFotoPreview" alt="Preview Foto Hasil" class="js-lightbox" data-title="Foto Hasil Pengerjaan">
                                <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                            </div>
                            <div class="form-check mt-2 d-none" id="editRemoveResultPhotoWrap">
                                <input class="form-check-input" type="checkbox" id="editRemoveResultPhoto" name="remove_result_photo" value="1">
                                <label class="form-check-label small text-danger" for="editRemoveResultPhoto">Hapus foto hasil saat disimpan</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Perbarui Laporan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Kelola Foto Request & Hasil Pengerjaan -->
<div class="modal fade" id="photoReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-images me-2 text-secondary"></i> Kelola Foto Request &amp; Hasil Pengerjaan
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="photoReportForm" enctype="multipart/form-data" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="edit_foto">
                <input type="hidden" name="id" id="photoReportId">
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Laporan: <strong class="text-dark" id="photoReportDesc">-</strong>.
                        Kedua gambar disimpan terpisah dan dapat diperbarui atau dihapus secara independen.
                    </p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border bg-light bg-opacity-50 h-100">
                                <label class="form-label" for="photoFile">
                                    <i class="fas fa-clipboard-list text-primary me-1"></i> Foto Request (Permintaan)
                                </label>
                                <input type="file" class="form-control" id="photoFile" name="foto" accept="image/jpeg,image/png,image/gif,image/webp">
                                <small class="text-muted d-block mt-1">Format JPG, PNG, GIF, WEBP maks. 5 MB.</small>
                                <div class="image-preview-box d-none" id="photoFilePreviewWrap">
                                    <img src="" id="photoFilePreview" alt="Preview Foto Request" class="js-lightbox" data-title="Foto Request">
                                    <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                                </div>
                                <div class="small text-muted fst-italic mt-2 d-none" id="photoFileEmptyNote">Belum ada foto Request yang tersimpan.</div>
                                <div class="form-check mt-2 d-none" id="photoRemoveReqWrap">
                                    <input class="form-check-input" type="checkbox" id="photoRemoveReq" name="remove_photo" value="1">
                                    <label class="form-check-label small text-danger" for="photoRemoveReq">Hapus foto Request</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border bg-light bg-opacity-50 h-100">
                                <label class="form-label" for="photoResultFile">
                                    <i class="fas fa-check-circle text-success me-1"></i> Foto Hasil Pengerjaan
                                </label>
                                <input type="file" class="form-control" id="photoResultFile" name="result_photo" accept="image/jpeg,image/png,image/gif,image/webp">
                                <small class="text-muted d-block mt-1">Format JPG, PNG, GIF, WEBP maks. 5 MB.</small>
                                <div class="image-preview-box d-none" id="photoResultFilePreviewWrap">
                                    <img src="" id="photoResultFilePreview" alt="Preview Foto Hasil" class="js-lightbox" data-title="Foto Hasil Pengerjaan">
                                    <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                                </div>
                                <div class="small text-muted fst-italic mt-2 d-none" id="photoResultFileEmptyNote">Belum ada foto hasil pengerjaan yang tersimpan.</div>
                                <div class="form-check mt-2 d-none" id="photoRemoveResWrap">
                                    <input class="form-check-input" type="checkbox" id="photoRemoveRes" name="remove_result_photo" value="1">
                                    <label class="form-check-label small text-danger" for="photoRemoveRes">Hapus foto hasil pengerjaan</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Perubahan Foto</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Riwayat Aktivitas CRUD (Termasuk Hapus) -->
<div class="modal fade" id="crudHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-history me-2 text-primary"></i> Riwayat Aktivitas Data Laporan (CRUD)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">
                    Menampilkan pencatatan otomatis tanggal dan waktu (hingga detik) untuk setiap aktivitas tambah, ubah, perubahan status, dan hapus laporan.
                </p>
                <div class="audit-timeline" id="crudHistoryModalList" style="max-height: 420px;">
                    <div class="small text-muted fst-italic py-2">Memuat riwayat...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" id="btnRefreshCrudHistory">
                    <i class="fas fa-sync-alt me-1"></i> Muat Ulang
                </button>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

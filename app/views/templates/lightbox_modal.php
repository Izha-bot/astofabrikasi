<!-- Universal Lightbox Modal -->
<div class="modal fade" id="astoLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-header border-secondary border-opacity-25 bg-dark text-white py-3 px-4">
                <div class="d-flex flex-column">
                    <h6 class="modal-title fw-bold mb-0" id="astoLightboxTitle">Pratinjau Gambar</h6>
                    <small class="text-secondary" id="astoLightboxSubtitle"></small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="#" id="astoLightboxOpenNew" target="_blank" rel="noopener"
                        class="btn btn-sm btn-outline-light rounded-pill px-3" title="Buka di tab baru">
                        <i class="fas fa-external-link-alt me-1"></i> Tab Baru
                    </a>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
            </div>
            <div class="modal-body p-3 text-center bg-black bg-opacity-50">
                <img src="" id="astoLightboxImg" alt="Pratinjau Gambar" class="img-fluid rounded-3"
                    style="max-height: 76vh; object-fit: contain;">
            </div>
        </div>
    </div>
</div>

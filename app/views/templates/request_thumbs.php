<?php
if (!function_exists('render_request_thumbs')) {
    function render_request_thumbs(string $photoUrl, string $resultPhotoUrl, string $desc = '', string $lokasi = ''): string
    {
        if ($photoUrl === '' && $resultPhotoUrl === '') {
            return '<div class="d-flex align-items-center justify-content-center bg-light rounded text-muted flex-shrink-0"'
                . ' style="width: 46px; height: 46px; border: 1.5px solid var(--ind-border);">'
                . '<i class="fas fa-image" style="opacity: 0.55;"></i></div>';
        }

        $html = '<div class="d-flex align-items-center gap-1 flex-shrink-0">';
        $safeDesc = $desc !== '' ? $desc : 'Foto Laporan';

        if ($photoUrl !== '') {
            $html .= '<div class="position-relative" title="Foto Request">'
                . '<img src="' . Security::e($photoUrl) . '" alt="Foto Request" class="table-img-thumb js-lightbox"'
                . ' data-src="' . Security::e($photoUrl) . '"'
                . ' data-title="' . Security::e($safeDesc . ' — Foto Request') . '"'
                . ' data-subtitle="' . Security::e($lokasi) . '">'
                . '<span class="position-absolute bottom-0 start-0 badge bg-primary px-1 py-0" style="font-size: 0.56rem; pointer-events: none;">Req</span>'
                . '</div>';
        }

        if ($resultPhotoUrl !== '') {
            $html .= '<div class="position-relative" title="Foto Hasil Pengerjaan">'
                . '<img src="' . Security::e($resultPhotoUrl) . '" alt="Foto Hasil Pengerjaan" class="table-img-thumb js-lightbox"'
                . ' data-src="' . Security::e($resultPhotoUrl) . '"'
                . ' data-title="' . Security::e($safeDesc . ' — Foto Hasil Pengerjaan') . '"'
                . ' data-subtitle="' . Security::e($lokasi) . '">'
                . '<span class="position-absolute bottom-0 start-0 badge bg-success px-1 py-0" style="font-size: 0.56rem; pointer-events: none;">Hasil</span>'
                . '</div>';
        }

        $html .= '</div>';
        return $html;
    }
}

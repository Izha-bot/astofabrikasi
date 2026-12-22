<?php
if (!function_exists('render_request_thumbs')) {
    function render_request_thumbs(string $photoUrl, string $resultPhotoUrl, string $desc = '', string $lokasi = ''): string
    {
        if ($photoUrl === '' && $resultPhotoUrl === '') {
            return '<div class="thumb-placeholder" title="Belum ada foto">'
                . '<i class="fas fa-image"></i></div>';
        }

        $html = '<div class="thumb-stack">';
        $safeDesc = $desc !== '' ? $desc : 'Foto Laporan';

        if ($photoUrl !== '') {
            $html .= '<div class="position-relative" title="Foto Request (klik untuk memperbesar)">'
                . '<img src="' . Security::e($photoUrl) . '" alt="Foto Request" class="table-img-thumb js-lightbox"'
                . ' data-src="' . Security::e($photoUrl) . '"'
                . ' data-title="' . Security::e($safeDesc . ' — Foto Request') . '"'
                . ' data-subtitle="' . Security::e($lokasi) . '">'
                . '<span class="thumb-tag is-req">Req</span>'
                . '</div>';
        }

        if ($resultPhotoUrl !== '') {
            $html .= '<div class="position-relative" title="Foto Hasil Pengerjaan (klik untuk memperbesar)">'
                . '<img src="' . Security::e($resultPhotoUrl) . '" alt="Foto Hasil Pengerjaan" class="table-img-thumb js-lightbox"'
                . ' data-src="' . Security::e($resultPhotoUrl) . '"'
                . ' data-title="' . Security::e($safeDesc . ' — Foto Hasil Pengerjaan') . '"'
                . ' data-subtitle="' . Security::e($lokasi) . '">'
                . '<span class="thumb-tag is-res">Hasil</span>'
                . '</div>';
        }

        $html .= '</div>';
        return $html;
    }
}

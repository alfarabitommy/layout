<?php
/**
 * File: /includes/functions.php
 * Berisi fungsi-fungsi bantuan untuk proyek.
 */

/**
 * Menghasilkan URL thumbnail yang benar, baik dari link eksternal maupun file lokal.
 * @param string $path Path yang tersimpan di database.
 * @return string URL lengkap ke gambar thumbnail.
 */
function get_thumbnail_url($path) {
    if (empty($path)) {
        // URL ke gambar placeholder jika thumbnail kosong
        return 'https://placehold.co/600x400.png?text=No+Image';
    }
    // Jika path sudah merupakan URL lengkap, langsung kembalikan
    if (strpos($path, 'http') === 0) {
        return $path;
    }
    // Jika bukan, gabungkan dengan BASE_URL
    return BASE_URL . '/' . $path;
}
?>
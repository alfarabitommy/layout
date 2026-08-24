<?php
/**
 * File: /includes/pagination.php
 * Berisi fungsi untuk membuat link paginasi.
 */

function generate_pagination($total_pages, $current_page, $base_url) {
    if ($total_pages <= 1) {
        return '';
    }

    // Tentukan pemisah URL (? atau &)
    $separator = (strpos($base_url, '?') === false) ? '?' : '&';

    $html = '<div class="pagination">';

    // Tombol "Previous"
    if ($current_page > 1) {
        $html .= '<a href="' . $base_url . $separator . 'page=' . ($current_page - 1) . '">&laquo; Prev</a>';
    }

    // Link halaman
    for ($i = 1; $i <= $total_pages; $i++) {
        if ($i == $current_page) {
            $html .= '<a href="#" class="active">' . $i . '</a>';
        } else {
            $html .= '<a href="' . $base_url . $separator . 'page=' . $i . '">' . $i . '</a>';
        }
    }

    // Tombol "Next"
    if ($current_page < $total_pages) {
        $html .= '<a href="' . $base_url . $separator . 'page=' . ($current_page + 1) . '">Next &raquo;</a>';
    }

    $html .= '</div>';
    return $html;
}
?>

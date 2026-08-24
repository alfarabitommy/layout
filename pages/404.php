<?php
// pages/404.php — Halaman tidak ditemukan
// Defensif: pastikan status HTTP 404 meskipun dipanggil langsung.
http_response_code(404);

// Pastikan dependensi tersedia bila file ini diakses langsung
// (biasanya sudah dimuat oleh index.php / halaman pemanggil).
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// SEO vars — dikonsumsi oleh partials/header.php
$page_title = 'Halaman Tidak Ditemukan';
$meta_description = 'Halaman yang Anda cari tidak ditemukan atau telah dipindahkan.';
$meta_keywords = '404, halaman tidak ditemukan, bokep, video';
$meta_robots = 'noindex, nofollow';

require 'partials/header.php';
?>

<div class="content-box">
    <div class="page-description">
        <h1>404 — Halaman Tidak Ditemukan</h1>
        <p>Maaf, halaman yang Anda cari tidak ditemukan atau telah dipindahkan.</p>
        <p><a href="<?php echo BASE_URL; ?>/">&larr; Kembali ke Beranda</a></p>
    </div>

    <div class="content-box" style="margin-top:20px;">
        <form action="<?php echo BASE_URL; ?>/cari" method="get" class="search-form">
            <input type="search" name="q" placeholder="Cari video..." required>
            <button type="submit">Cari</button>
        </form>
    </div>
</div>

<?php require 'partials/footer.php'; ?>

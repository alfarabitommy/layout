<?php
// Muat file konfigurasi utama
require_once 'includes/config.php';
// Muat koneksi database
require_once 'includes/db.php';
// Di dalam file /index.php
require_once 'includes/functions.php'; // <-- TAMBAHKAN BARIS INI

// Path dari URL
$path = $_GET['path'] ?? '';

// Routing sederhana
switch (true) {
    case $path === '': require 'pages/home.php'; break;
    // Di dalam file /index.php, tambahkan 2 case ini:
    case $path === 'gambar-bokep': require 'pages/gallery.php'; break;
    case preg_match('#^album/([^/]+)$#', $path, $m): $album_slug = $m[1]; require 'pages/album.php'; break;
    case preg_match('#^nonton/([a-z0-9-]+)$#', $path, $m): $video_slug = $m[1]; require 'pages/watch.php'; break;
    case preg_match('#^kategori/([^/]+)$#', $path, $m): $category_slug = $m[1]; require 'pages/category.php'; break;
    case preg_match('#^tag/([^/]+)$#', $path, $m): $tag_slug = $m[1]; require 'pages/tag.php'; break;
    case $path === 'cari': require 'pages/search.php'; break;
    default: http_response_code(404); require 'pages/404.php'; break;
}
?>

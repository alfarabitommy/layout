<?php
require_once 'includes/config.php';
require_once 'includes/db.php';

header("Content-Type: application/xml; charset=utf-8");

// Escape semua nilai untuk konteks XML (slug/URL aman hari ini, tetapi
// sitemap harus robust terhadap nilai apa pun).
function sitemap_escape(string $value): string {
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// URL Halaman Utama
echo "  <url>\n";
echo "    <loc>" . sitemap_escape(BASE_URL . '/') . "</loc>\n";
echo "    <changefreq>daily</changefreq>\n";
echo "    <priority>1.0</priority>\n";
echo "  </url>\n";

// URL Halaman Video
$stmt = $conn->query("SELECT slug, publish_at FROM videos WHERE publish_at <= NOW() ORDER BY publish_at DESC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  <url>\n";
    echo "    <loc>" . sitemap_escape(BASE_URL . '/nonton/' . $row['slug']) . "</loc>\n";
    echo "    <lastmod>" . sitemap_escape(date(DATE_ATOM, strtotime($row['publish_at']))) . "</lastmod>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>0.8</priority>\n";
    echo "  </url>\n";
}

// URL Halaman Kategori
$stmt = $conn->query("SELECT slug FROM categories");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  <url>\n";
    echo "    <loc>" . sitemap_escape(BASE_URL . '/kategori/' . $row['slug']) . "</loc>\n";
    echo "    <changefreq>daily</changefreq>\n";
    echo "    <priority>0.9</priority>\n";
    echo "  </url>\n";
}

// URL Galeri Gambar
echo "  <url>\n";
echo "    <loc>" . sitemap_escape(BASE_URL . '/gambar-bokep') . "</loc>\n";
echo "    <changefreq>daily</changefreq>\n";
echo "    <priority>0.8</priority>\n";
echo "  </url>\n";

// URL Album Foto (hanya yang sudah tayang)
$stmt = $conn->query("SELECT slug, publish_at FROM photo_albums WHERE publish_at <= NOW() ORDER BY publish_at DESC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  <url>\n";
    echo "    <loc>" . sitemap_escape(BASE_URL . '/album/' . $row['slug']) . "</loc>\n";
    echo "    <lastmod>" . sitemap_escape(date(DATE_ATOM, strtotime($row['publish_at']))) . "</lastmod>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>0.7</priority>\n";
    echo "  </url>\n";
}

echo '</urlset>';
?>

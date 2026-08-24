<?php
require_once 'includes/config.php';
require_once 'includes/db.php';

header("Content-Type: application/xml; charset=utf-8");

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// URL Halaman Utama
echo "  <url>\n";
echo "    <loc>" . BASE_URL . "/</loc>\n";
echo "    <changefreq>daily</changefreq>\n";
echo "    <priority>1.0</priority>\n";
echo "  </url>\n";

// URL Halaman Video
$stmt = $conn->query("SELECT slug, publish_at FROM videos WHERE publish_at <= NOW() ORDER BY publish_at DESC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  <url>\n";
    echo "    <loc>" . BASE_URL . "/nonton/" . $row['slug'] . "</loc>\n";
    echo "    <lastmod>" . date(DATE_ATOM, strtotime($row['publish_at'])) . "</lastmod>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>0.8</priority>\n";
    echo "  </url>\n";
}

// URL Halaman Kategori
$stmt = $conn->query("SELECT slug FROM categories");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  <url>\n";
    echo "    <loc>" . BASE_URL . "/kategori/" . $row['slug'] . "</loc>\n";
    echo "    <changefreq>daily</changefreq>\n";
    echo "    <priority>0.9</priority>\n";
    echo "  </url>\n";
}

echo '</urlset>';
?>

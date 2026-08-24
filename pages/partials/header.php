<?php
// Query menu kategori — urutan custom
$sql = "
    SELECT slug, name 
    FROM categories
    ORDER BY
      CASE name
        WHEN 'Bokep Indo' THEN 1
        WHEN 'Bokep Jilbab' THEN 2
        WHEN 'Bokep Jepang' THEN 3
        WHEN 'Bokep Barat' THEN 4
        ELSE 5
      END ASC
";
$stmt = $conn->query($sql);
$categories_menu = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php
// --- Meta Tags & Branding (APP_NAME dari .env / includes/config.php) ---
$site_name = APP_NAME;
$default_description = APP_NAME . " adalah situs nonton video bokep terbaru dan terlengkap. Streaming bokep indo, bokep jepang, bokep jilbab, dan bokep viral kualitas HD.";
$default_keywords = "bokep, bokep indo, bokep jepang, bokep jilbab, bokep viral, nonton bokep";

// Nilai MENTAH dari halaman (belum di-escape) — escaping dilakukan SATU kali di sini.
$page_title_raw = isset($page_title) ? $page_title : 'Nonton Bokep Terbaru';
$meta_description_raw = isset($meta_description) ? $meta_description : $default_description;
$meta_keywords_raw = isset($meta_keywords) ? $meta_keywords : $default_keywords;

// Canonical URL — default ke URL saat ini; halaman boleh mengeset $canonical_url
$canonical_url = isset($canonical_url) ? $canonical_url : (BASE_URL . ($_SERVER['REQUEST_URI'] ?? '/'));

// OpenGraph / Twitter — halaman boleh mengeset $og_type, $og_image, $og_title, $og_description
$og_type = isset($og_type) ? $og_type : 'website';
$og_image = isset($og_image) ? $og_image : '';
$og_title_raw = isset($og_title) ? $og_title : $page_title_raw;
$og_description_raw = isset($og_description) ? $og_description : $meta_description_raw;

// Robots — halaman boleh mengeset $meta_robots (mis. 'noindex, nofollow' di 404 / pencarian kosong)
$meta_robots = isset($meta_robots) ? $meta_robots : '';

// Output HTML ter-escape sekali
$page_title = htmlspecialchars($page_title_raw) . ' - ' . htmlspecialchars($site_name);
$meta_description = htmlspecialchars($meta_description_raw);
$meta_keywords = htmlspecialchars($meta_keywords_raw);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <meta name="description" content="<?php echo $meta_description; ?>">
    <meta name="keywords" content="<?php echo $meta_keywords; ?>">
    <?php if ($meta_robots !== ''): ?>
    <meta name="robots" content="<?php echo htmlspecialchars($meta_robots); ?>">
    <?php endif; ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>">
    <meta property="og:type" content="<?php echo htmlspecialchars($og_type); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonical_url); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($og_title_raw); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($og_description_raw); ?>">
    <?php if ($og_image !== ''): ?>
    <meta property="og:image" content="<?php echo htmlspecialchars($og_image); ?>">
    <?php endif; ?>
    <meta property="og:site_name" content="<?php echo htmlspecialchars($site_name); ?>">
    <meta property="og:locale" content="id_ID">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($og_title_raw); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($og_description_raw); ?>">
    <?php if ($og_image !== ''): ?>
    <meta name="twitter:image" content="<?php echo htmlspecialchars($og_image); ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <?php if (isset($schema_markup)): echo $schema_markup; endif; // Untuk Schema di halaman nonton ?>
</head>
<body>
    <header>
        <div class="container">
            <a href="<?php echo BASE_URL; ?>/" class="logo"><?php echo htmlspecialchars($site_name); ?></a>
            
            <!-- Tombol Hamburger (hanya terlihat di mobile) -->
            <button class="menu-toggle" id="mobile-menu">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </button>

            <!-- Navigasi Utama -->
            <nav class="main-nav" id="main-nav">
                <?php foreach ($categories_menu as $cat): ?>
                    <a href="<?php echo BASE_URL; ?>/kategori/<?php echo htmlspecialchars($cat['slug']); ?>"><?php echo htmlspecialchars($cat['name']); ?></a>
                <?php endforeach; ?>
                <a href="<?php echo BASE_URL; ?>/gambar-bokep">Gambar Bokep</a>
            </nav>

            <form action="<?php echo BASE_URL; ?>/cari" method="get" class="search-form">
                <input type="search" name="q" placeholder="Pencarian..." required>
                <button type="submit">Cari</button>
            </form>
        </div>
    </header>
    <main class="container">

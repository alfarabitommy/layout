<?php
// PERUBAHAN: Mengubah query untuk mengurutkan menu secara custom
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
$stmt = $conn->query("SELECT slug, name FROM categories ORDER BY CASE name WHEN 'Bokep Indo' THEN 1 WHEN 'Bokep Jilbab' THEN 2 WHEN 'Bokep Jepang' THEN 3 WHEN 'Bokep Barat' THEN 4 ELSE 5 END ASC");
$categories_menu = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Default Meta Tags
$site_name = "BokepAja";
$default_description = "BokepAja adalah situs nonton video bokep terbaru dan terlengkap. Streaming bokep indo, bokep jepang, bokep jilbab, dan bokep viral kualitas HD.";
$default_keywords = "bokep, bokep indo, bokep jepang, bokep jilbab, bokep viral, nonton bokep";

$page_title = isset($page_title) ? htmlspecialchars($page_title) . ' - ' . $site_name : $site_name . ' - Nonton Bokep Terbaru';
$meta_description = isset($meta_description) ? htmlspecialchars($meta_description) : $default_description;
$meta_keywords = isset($meta_keywords) ? htmlspecialchars($meta_keywords) : $default_keywords;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <meta name="description" content="<?php echo $meta_description; ?>">
    <meta name="keywords" content="<?php echo $meta_keywords; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    <?php if (isset($schema_markup)): echo $schema_markup; endif; // Untuk Schema di halaman nonton ?>
</head>
<body>
    <header>
        <div class="container">
            <a href="<?php echo BASE_URL; ?>/" class="logo">BokepAja</a>
            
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

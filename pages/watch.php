<?php
$stmt = $conn->prepare("SELECT v.* FROM videos v WHERE v.slug = ? AND v.publish_at <= NOW()");
$stmt->execute([$video_slug]);
$video = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$video) { http_response_code(404); require '404.php'; exit(); }

// Ambil semua kategori untuk video ini
$categories_stmt = $conn->prepare("SELECT c.name, c.slug FROM categories c JOIN video_categories vc ON c.id = vc.category_id WHERE vc.video_id = ?");
$categories_stmt->execute([$video['id']]);
$video_categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil semua tag untuk video ini
$tags_stmt = $conn->prepare("SELECT t.name, t.slug FROM tags t JOIN video_tags vt ON t.id = vt.tag_id WHERE vt.video_id = ?");
$tags_stmt->execute([$video['id']]);
$tags = $tags_stmt->fetchAll(PDO::FETCH_ASSOC);

// --- PERSIAPAN DATA UNTUK SEO (nilai mentah — escaping tunggal di header.php) ---
$page_title = $video['title'];
$meta_description = !empty($video['meta_description'])
    ? $video['meta_description']
    : 'Nonton video ' . $video['title'] . ' kualitas HD gratis hanya di ' . APP_NAME . '.';
$meta_keywords = implode(', ', array_column($tags, 'name'));

// OpenGraph — tipe video & gambar dari thumbnail (jika ada)
$og_type = 'video.other';
if (!empty($video['thumbnail_url'])) {
    $og_image = get_thumbnail_url($video['thumbnail_url']);
}

// --- MEMBUAT SCHEMA MARKUP (JSON-LD) UNTUK VIDEO ---
// Membangun array lalu json_encode() — aman untuk semua karakter (termasuk
// tanda kutip / </script>) tanpa string concatenation yang rapuh.
$schema_data = [
    '@context'    => 'https://schema.org',
    '@type'       => 'VideoObject',
    'name'        => $video['title'],
    'description' => $meta_description,
    'uploadDate'  => date('Y-m-d', strtotime($video['publish_at'])),
    'duration'    => format_iso8601_duration((string)($video['duration'] ?? '')),
];
// Thumbnail hanya disertakan bila benar-benar ada (jangan pakai placeholder)
if (!empty($video['thumbnail_url'])) {
    $schema_data['thumbnailUrl'] = get_thumbnail_url($video['thumbnail_url']);
}
// embedUrl — ambil src asli iframe dari embed_code bila tersedia
if (preg_match('#src=["\']([^"\']+)["\']#i', $video['embed_code'], $m)) {
    $schema_data['embedUrl'] = $m[1];
} else {
    $schema_data['embedUrl'] = BASE_URL . '/nonton/' . $video['slug'];
}
$schema_markup = '<script type="application/ld+json">'
    . json_encode($schema_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
    . '</script>';

// Ambil 8 video terkait pertama
$initial_related_limit = 8;
$related_videos = [];
$first_category_id = 0;

if (!empty($video_categories)) {
    $cat_id_stmt = $conn->prepare("SELECT id FROM categories WHERE slug = ?");
    $cat_id_stmt->execute([$video_categories[0]['slug']]);
    $first_category_id = $cat_id_stmt->fetchColumn();

    if ($first_category_id) {
        $related_stmt = $conn->prepare("SELECT v.title, v.slug, v.thumbnail_url, v.duration FROM videos v JOIN video_categories vc ON v.id = vc.video_id WHERE vc.category_id = ? AND v.id != ? AND v.publish_at <= NOW() ORDER BY v.publish_at DESC LIMIT ?");
        $related_stmt->bindValue(1, $first_category_id, PDO::PARAM_INT);
        $related_stmt->bindValue(2, $video['id'], PDO::PARAM_INT);
        $related_stmt->bindValue(3, $initial_related_limit, PDO::PARAM_INT);
        $related_stmt->execute();
        $related_videos = $related_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Muat header SETELAH semua variabel SEO didefinisikan
require 'partials/header.php';
?>

<div class="watch-page-layout">
    <div class="watch-main-content">
        <div class="video-player-wrapper"><?php echo $video['embed_code']; ?></div>
        
        <!-- Wrapper baru untuk konten di bawah player -->
        <div class="watch-content-wrapper">
            <!-- Iklan Slot #1 (Hanya Mobile) — dinamis -->
            <?php render_ad_slot('watch_top_mobile_1', 'ad-slot-watch-top ad-mobile-only'); ?>

            <div class="video-meta">
                <h1><?php echo htmlspecialchars($video['title']); ?></h1>
                <p class="meta-info">
                    <span>Tanggal: <?php echo date('d F Y', strtotime($video['publish_at'])); ?></span>
                    <?php if (!empty($video_categories)): ?>
                        | <span>Kategori: 
                        <?php foreach ($video_categories as $index => $cat): ?>
                            <a href="<?php echo BASE_URL; ?>/kategori/<?php echo htmlspecialchars($cat['slug']); ?>"><?php echo htmlspecialchars($cat['name']); ?></a><?php if ($index < count($video_categories) - 1) echo ', '; ?>
                        <?php endforeach; ?>
                        </span>
                    <?php endif; ?>
                </p>
                <?php if (!empty($tags)): ?>
                <div class="tags-container">
                    <?php foreach ($tags as $tag): ?><a href="<?php echo BASE_URL; ?>/tag/<?php echo htmlspecialchars($tag['slug']); ?>" class="tag-item"><?php echo htmlspecialchars($tag['name']); ?></a><?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Iklan Slot #2 (Hanya Mobile) — dinamis -->
            <?php render_ad_slot('watch_top_mobile_2', 'ad-slot-watch-top ad-mobile-only'); ?>

            <?php if (!empty($related_videos)): ?>
            <section class="related-videos">
                <h2>Video Terkait</h2>
                <div class="video-grid" id="related-videos-grid">
                    <?php 
                    $video_count = 0;
                    foreach($related_videos as $related_video): 
                        $video_count++;
                    ?>
                        <div class="video-card">
                            <a href="<?php echo BASE_URL; ?>/nonton/<?php echo htmlspecialchars($related_video['slug']); ?>" class="thumbnail-container">
                                <img src="<?php echo get_thumbnail_url($related_video['thumbnail_url']); ?>" alt="<?php echo htmlspecialchars($related_video['title']); ?>" loading="lazy">
                                <span class="label-hd">HD</span>
                                <?php if (!empty($related_video['duration'])): ?>
                                    <span class="label-duration"><?php echo htmlspecialchars($related_video['duration']); ?></span>
                                <?php endif; ?>
                            </a>
                            <h3><a href="<?php echo BASE_URL; ?>/nonton/<?php echo htmlspecialchars($related_video['slug']); ?>"><?php echo htmlspecialchars($related_video['title']); ?></a></h3>
                        </div>
                    <?php 
                        // Sisipkan iklan 300x100 setelah video ke-4 (dinamis)
                        if ($video_count == 4): ?>
                            <?php render_ad_slot('watch_infeed_300x100', 'ad-slot-in-feed'); ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Iklan 300x250 di bawah grid video terkait (dinamis) -->
                <?php render_ad_slot('watch_bottom_rectangle', 'ad-slot-bottom-rectangle'); ?>
            </section>
            <?php endif; ?>
        </div> <!-- Akhir dari watch-content-wrapper -->
    </div>

    <?php
    // Sidebar (desktop) — hanya dirender jika slot aktif agar tidak ada
    // container kosong di layout.
    ob_start();
    render_ad_slot('watch_sidebar', 'ad-slot-sidebar');
    $watch_sidebar_ad = ob_get_clean();
    if ($watch_sidebar_ad !== ''): ?>
    <aside class="watch-sidebar ad-desktop-only">
        <?php echo $watch_sidebar_ad; ?>
    </aside>
    <?php endif; ?>
</div>

<?php require 'partials/footer.php'; ?>
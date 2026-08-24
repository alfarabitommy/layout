<?php
$page_title = "Home - Video Terbaru";
require 'partials/header.php';
require_once __DIR__ . '/../includes/pagination.php';

$videos_per_page = 24;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $videos_per_page;

// --- QUERY DINAMIS: feed video terbaru GLOBAL (tanpa filter kategori hardcoded) ---
$total_videos_req = $conn->query("SELECT COUNT(id) FROM videos WHERE publish_at <= NOW()");
$total_videos = $total_videos_req->fetchColumn();
$total_pages = ceil($total_videos / $videos_per_page);

$stmt = $conn->prepare("
    SELECT v.slug, v.title, v.thumbnail_url, v.duration 
    FROM videos v
    WHERE v.publish_at <= NOW()
    ORDER BY v.publish_at DESC 
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $videos_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!-- Iklan Atas 320x100 (dinamis) -->
<?php render_ad_slot('home_top_leaderboard', 'ad-slot-top-leaderboard'); ?>

<div class="content-box">
    <div class="page-description">
        <h2><?php echo htmlspecialchars(APP_NAME); ?> - Nonton Bokep Terbaru 2025</h2>
        <p><?php echo htmlspecialchars(APP_NAME); ?> adalah situs Bokep, Bokep Indo, Bokep Jepang, bokep viral terlengkap dan terupdate.</p>
    </div>

    <div class="video-grid">
        <?php if ($videos): 
            $video_count = 0;
            foreach($videos as $v): 
                $video_count++;
        ?>
            <div class="video-card">
                <a href="<?php echo BASE_URL; ?>/nonton/<?php echo htmlspecialchars($v['slug']); ?>" class="thumbnail-container">
                    <img src="<?php echo get_thumbnail_url($v['thumbnail_url']); ?>" alt="<?php echo htmlspecialchars($v['title']); ?>" loading="lazy">
                    <span class="label-hd">HD</span>
                    <?php if (!empty($v['duration'])): ?>
                        <span class="label-duration"><?php echo htmlspecialchars($v['duration']); ?></span>
                    <?php endif; ?>
                </a>
                <h3><a href="<?php echo BASE_URL; ?>/nonton/<?php echo htmlspecialchars($v['slug']); ?>"><?php echo htmlspecialchars($v['title']); ?></a></h3>
            </div>
        <?php 
            // --- LOGIKA IKLAN RESPONSIVE (dinamis) ---
            if ($video_count % 8 == 0 && $video_count != 24): ?>
                <?php render_ad_slot('home_infeed_mobile', 'ad-slot-in-feed ad-mobile-only'); ?>
            <?php endif;
            if ($video_count == 12): ?>
                <?php render_ad_slot('home_infeed_desktop', 'ad-slot-in-feed ad-desktop-only'); ?>
            <?php endif; ?>
        <?php endforeach; else: ?>
            <p>Belum ada video yang diunggah.</p>
        <?php endif; ?>
    </div>
    
    <!-- Iklan Bawah 300x250 (dinamis) -->
    <?php render_ad_slot('home_bottom_rectangle', 'ad-slot-bottom-rectangle'); ?>

    <?php echo generate_pagination($total_pages, $current_page, BASE_URL . '/'); ?>
</div>

<?php require 'partials/footer.php'; ?>

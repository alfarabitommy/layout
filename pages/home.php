<?php
$page_title = "Home - Video Terbaru";
require 'partials/header.php';
require_once __DIR__ . '/../includes/pagination.php';

$videos_per_page = 24;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $videos_per_page;

// --- PERUBAHAN 1: Query untuk menghitung total video HANYA dari kategori tertentu ---
$total_videos_req = $conn->query("
    SELECT COUNT(DISTINCT v.id) 
    FROM videos v
    JOIN video_categories vc ON v.id = vc.video_id
    JOIN categories c ON vc.category_id = c.id
    WHERE c.name IN ('Bokep Indo', 'Bokep Jilbab') AND v.publish_at <= NOW()
");
$total_videos = $total_videos_req->fetchColumn();
$total_pages = ceil($total_videos / $videos_per_page);

// --- PERUBAHAN 2: Query untuk mengambil video HANYA dari kategori tertentu ---
$stmt = $conn->prepare("
    SELECT v.slug, v.title, v.thumbnail_url, v.duration 
    FROM videos v
    JOIN video_categories vc ON v.id = vc.video_id
    JOIN categories c ON vc.category_id = c.id
    WHERE c.name IN ('Bokep Indo', 'Bokep Jilbab') AND v.publish_at <= NOW()
    GROUP BY v.id
    ORDER BY v.publish_at DESC 
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $videos_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Iklan Atas 320x100 -->
<div class="ad-slot-top-leaderboard">
    <img src="https://placehold.co/320x100.png?text=Iklan+320x100" alt="Iklan">
</div>

<div class="content-box">
    <div class="page-description">
        <h2>KingBokep - Nonton Bokep Terbaru 2025</h2>
        <p>KingBokep adalah situs Bokep, Bokep Indo, Bokep Jepang, bokep viral terlengkap dan terupdate.</p>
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
            // --- LOGIKA IKLAN RESPONSIVE ---
            if ($video_count % 8 == 0 && $video_count != 24): ?>
                <div class="ad-slot-in-feed ad-mobile-only">
                    <img src="https://placehold.co/300x100.png?text=Iklan+Mobile+300x100" alt="Iklan">
                </div>
            <?php endif;
            if ($video_count == 12): ?>
                <div class="ad-slot-in-feed ad-desktop-only">
                    <img src="https://placehold.co/300x100.png?text=Iklan+Desktop+300x100" alt="Iklan">
                </div>
            <?php endif; ?>
        <?php endforeach; else: ?>
            <p>Belum ada video yang diunggah.</p>
        <?php endif; ?>
    </div>
    
    <!-- Iklan Bawah 300x250 -->
    <div class="ad-slot-bottom-rectangle">
        <img src="https://placehold.co/300x250.png?text=Iklan+300x250" alt="Iklan">
    </div>

    <?php echo generate_pagination($total_pages, $current_page, BASE_URL . '/'); ?>
</div>

<?php require 'partials/footer.php'; ?>

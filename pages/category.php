<?php
require_once __DIR__ . '/../includes/pagination.php';

// Mengambil informasi kategori dari database berdasarkan slug di URL
$cat_stmt = $conn->prepare("SELECT id, name FROM categories WHERE slug = ?");
$cat_stmt->execute([$category_slug]);
$category = $cat_stmt->fetch(PDO::FETCH_ASSOC);

// Jika kategori tidak ditemukan, tampilkan halaman 404
if (!$category) { 
    http_response_code(404); 
    require '404.php'; 
    exit(); 
}

$page_title = "Kategori: " . htmlspecialchars($category['name']);
require 'partials/header.php';

// --- Logika Paginasi ---
$videos_per_page = 24;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $videos_per_page;

// Query BARU untuk menghitung total video berdasarkan relasi many-to-many
$total_videos_req = $conn->prepare("
    SELECT COUNT(v.id) 
    FROM videos v 
    JOIN video_categories vc ON v.id = vc.video_id 
    WHERE vc.category_id = ? AND v.publish_at <= NOW()
");
$total_videos_req->execute([$category['id']]);
$total_videos = $total_videos_req->fetchColumn();
$total_pages = ceil($total_videos / $videos_per_page);

// Query BARU untuk mengambil data video berdasarkan relasi many-to-many
$sql = "
    SELECT v.slug, v.title, v.thumbnail_url, v.duration 
    FROM videos v 
    JOIN video_categories vc ON v.id = vc.video_id 
    WHERE vc.category_id = :category_id AND v.publish_at <= NOW() 
    ORDER BY v.publish_at DESC 
    LIMIT :limit OFFSET :offset
";
$stmt = $conn->prepare($sql);
$stmt->bindValue(':category_id', $category['id'], PDO::PARAM_INT);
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
        <h2><?php echo htmlspecialchars($category['name']); ?></h2>
        <p>Kumpulan video <?php echo strtolower(htmlspecialchars($category['name'])); ?> dengan berbagai jenis adegan.</p>
    </div>

    <div class="video-grid">
        <?php if ($videos): 
            $video_count = 0;
            foreach($videos as $video): 
                $video_count++;
        ?>
            <div class="video-card">
                <a href="<?php echo BASE_URL; ?>/nonton/<?php echo htmlspecialchars($video['slug']); ?>" class="thumbnail-container">
                    <img src="<?php echo get_thumbnail_url($video['thumbnail_url']); ?>" alt="<?php echo htmlspecialchars($video['title']); ?>">
                    <span class="label-hd">HD</span>
                    <?php if (!empty($video['duration'])): ?>
                        <span class="label-duration"><?php echo htmlspecialchars($video['duration']); ?></span>
                    <?php endif; ?>
                </a>
                <h3><a href="<?php echo BASE_URL; ?>/nonton/<?php echo htmlspecialchars($video['slug']); ?>"><?php echo htmlspecialchars($video['title']); ?></a></h3>
            </div>
        <?php 
            // --- LOGIKA IKLAN RESPONSIVE ---
            if ($video_count % 8 == 0 && $video_count != 24): ?>
                <div class="ad-slot-in-feed ad-mobile-only"><img src="https://placehold.co/300x100.png?text=Iklan+Mobile+300x100" alt="Iklan"></div>
            <?php endif;
            if ($video_count == 12): ?>
                <div class="ad-slot-in-feed ad-desktop-only"><img src="https://placehold.co/300x100.png?text=Iklan+Desktop+300x100" alt="Iklan"></div>
            <?php endif; ?>
        <?php endforeach; else: ?>
            <p>Tidak ada video di kategori ini.</p>
        <?php endif; ?>
    </div>
    
    <!-- Iklan Bawah 300x250 -->
    <div class="ad-slot-bottom-rectangle">
        <img src="https://placehold.co/300x250.png?text=Iklan+300x250" alt="Iklan">
    </div>
    
    <?php echo generate_pagination($total_pages, $current_page, BASE_URL . '/kategori/' . $category_slug); ?>
</div>

<?php require 'partials/footer.php'; ?>

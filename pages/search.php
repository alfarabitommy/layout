<?php
require_once __DIR__ . '/../includes/pagination.php';

$search_query = $_GET['q'] ?? '';
$page_title = 'Hasil Pencarian untuk: ' . htmlspecialchars($search_query);
require 'partials/header.php';

$videos = [];
$total_videos = 0;
$total_pages = 0;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

if (!empty($search_query)) {
    $videos_per_page = 24;
    $offset = ($current_page - 1) * $videos_per_page;
    $search_param = '%' . $search_query . '%';

    $total_videos_req = $conn->prepare("SELECT COUNT(id) FROM videos WHERE title LIKE :search_query AND publish_at <= NOW()");
    $total_videos_req->execute([':search_query' => $search_param]);
    $total_videos = $total_videos_req->fetchColumn();
    $total_pages = ceil($total_videos / $videos_per_page);

    $sql = "SELECT slug, title, thumbnail_url, duration FROM videos WHERE title LIKE :search_query AND publish_at <= NOW() ORDER BY publish_at DESC LIMIT :limit OFFSET :offset";
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':search_query', $search_param, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $videos_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="content-box">
    <div class="page-description">
        <h2>Ditemukan <?php echo $total_videos; ?> hasil untuk "<?php echo htmlspecialchars($search_query); ?>"</h2>
    </div>
    
    <div class="video-grid">
        <?php if ($videos): 
            $video_count = 0;
            foreach($videos as $video): 
                $video_count++;
        ?>
            <div class="video-card">
                <a href="<?php echo BASE_URL; ?>/nonton/<?php echo htmlspecialchars($video['slug']); ?>" class="thumbnail-container">
                    <img src="<?php echo get_thumbnail_url($video['thumbnail_url']); ?>" alt="<?php echo htmlspecialchars($video['title']); ?>" loading="lazy">
                    <span class="label-hd">HD</span>
                    <?php if (!empty($video['duration'])): ?>
                        <span class="label-duration"><?php echo htmlspecialchars($video['duration']); ?></span>
                    <?php endif; ?>
                </a>
                <h3><a href="<?php echo BASE_URL; ?>/nonton/<?php echo htmlspecialchars($video['slug']); ?>"><?php echo htmlspecialchars($video['title']); ?></a></h3>
            </div>
        <?php 
            // ... (logika iklan tetap sama) ...
        ?>
        <?php endforeach; else: ?>
            <p>Tidak ada video yang ditemukan dengan kata kunci tersebut.</p>
        <?php endif; ?>
    </div>

    <?php 
    if (!empty($search_query)) {
        echo generate_pagination($total_pages, $current_page, BASE_URL . '/cari?q=' . urlencode($search_query)); 
    }
    ?>
</div>

<?php require 'partials/footer.php'; ?>

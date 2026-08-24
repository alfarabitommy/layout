<?php
require_once __DIR__ . '/../includes/pagination.php';

$tag_stmt = $conn->prepare("SELECT id, name FROM tags WHERE slug = ?");
$tag_stmt->execute([$tag_slug]);
$tag = $tag_stmt->fetch(PDO::FETCH_ASSOC);

if (!$tag) { http_response_code(404); require '404.php'; exit(); }

$page_title = "Tag: " . htmlspecialchars($tag['name']);
require 'partials/header.php';

$videos_per_page = 24;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $videos_per_page;

$total_videos_req = $conn->prepare("SELECT COUNT(v.id) FROM videos v JOIN video_tags vt ON v.id = vt.video_id WHERE vt.tag_id = ? AND v.publish_at <= NOW()");
$total_videos_req->execute([$tag['id']]);
$total_videos = $total_videos_req->fetchColumn();
$total_pages = ceil($total_videos / $videos_per_page);

$sql = "SELECT v.slug, v.title, v.thumbnail_url, v.duration FROM videos v JOIN video_tags vt ON v.id = vt.video_id WHERE vt.tag_id = :tag_id AND v.publish_at <= NOW() ORDER BY v.publish_at DESC LIMIT :limit OFFSET :offset";
$stmt = $conn->prepare($sql);
$stmt->bindValue(':tag_id', $tag['id'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $videos_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content-box">
    <div class="page-description">
        <h2><?php echo htmlspecialchars($tag['name']); ?></h2>
        <p>Koleksi video <?php echo strtolower(htmlspecialchars($tag['name'])); ?> terlengkap. ✓ Update terbaru setiap hari.</p>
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
            // ... (logika iklan tetap sama) ...
        ?>
        <?php endforeach; else: ?>
            <p>Tidak ada video dengan tag ini.</p>
        <?php endif; ?>
    </div>

    <?php echo generate_pagination($total_pages, $current_page, BASE_URL . '/tag/' . $tag_slug); ?>
</div>

<?php require 'partials/footer.php'; ?>

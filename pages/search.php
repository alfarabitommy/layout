<?php
require_once __DIR__ . '/../includes/pagination.php';

$search_query = trim($_GET['q'] ?? '');
$page_title = 'Hasil Pencarian untuk: ' . $search_query;

$videos = [];
$total_videos = 0;
$total_pages = 0;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

if ($search_query !== '') {
    $videos_per_page = 24;
    $offset = ($current_page - 1) * $videos_per_page;

    // Gunakan FULLTEXT index (ft_videos_title_meta) hanya jika hasil sanitasi
    // mengandung setidaknya satu token >= 4 byte (ft_min_word_len). Query yang
    // sangat pendek / tanpa token panjang di-fallback ke LIKE agar tidak
    // menghasilkan "matches-all" (FULLTEXT mengabaikan kata pendek).
    $match_query = preg_replace('/[+\-<>()~*"@]+/', ' ', $search_query);
    $has_long_token = false;
    foreach (preg_split('/\s+/', trim($match_query)) as $token) {
        if (strlen($token) >= 4) { $has_long_token = true; break; }
    }
    if ($has_long_token) {
        // Dengan EMULATE_PREPARES=false, placeholder sebagai argumen AGAINST
        // ditolak di sebagian versi MariaDB (error 1210) — inline string yang
        // sudah di-quote() dengan aman (tanpa risiko SQL injection).
        $quoted = $conn->quote($match_query);
        $where_clause = "MATCH(title, meta_description) AGAINST($quoted IN BOOLEAN MODE) AND publish_at <= NOW()";
        $bind_search = false;
    } else {
        $where_clause = "title LIKE :search_query AND publish_at <= NOW()";
        $bind_search = true;
    }

    $total_videos_req = $conn->prepare("SELECT COUNT(id) FROM videos WHERE " . $where_clause);
    if ($bind_search) {
        $total_videos_req->bindValue(':search_query', '%' . $search_query . '%', PDO::PARAM_STR);
    }
    $total_videos_req->execute();
    $total_videos = $total_videos_req->fetchColumn();
    $total_pages = ceil($total_videos / $videos_per_page);

    $sql = "SELECT slug, title, thumbnail_url, duration FROM videos WHERE " . $where_clause . " ORDER BY publish_at DESC LIMIT :limit OFFSET :offset";
    $stmt = $conn->prepare($sql);
    if ($bind_search) {
        $stmt->bindValue(':search_query', '%' . $search_query . '%', PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $videos_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Halaman hasil tanpa video (atau query kosong) tidak boleh terindeks
if ($total_videos === 0) {
    $meta_robots = 'noindex, nofollow';
}

// Header dimuat SETELAH data siap agar $meta_robots dapat diset di atas
require 'partials/header.php';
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

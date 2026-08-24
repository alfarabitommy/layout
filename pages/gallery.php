<?php
$page_title = "Galeri Gambar Bokep";
require 'partials/header.php';
require_once __DIR__ . '/../includes/pagination.php'; // Muat fungsi paginasi

// --- LOGIKA PAGINASI & PENGAMBILAN DATA ---
$albums_per_page = 24;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $albums_per_page;

// Hitung total album yang sudah waktunya tayang
$total_albums_req = $conn->query("SELECT COUNT(id) FROM photo_albums WHERE publish_at <= NOW()");
$total_albums = $total_albums_req->fetchColumn();
$total_pages = ceil($total_albums / $albums_per_page);

// Ambil album untuk halaman ini
$stmt = $conn->prepare("SELECT * FROM photo_albums WHERE publish_at <= NOW() ORDER BY publish_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $albums_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$albums = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Iklan Atas 320x100 -->
<div class="ad-slot-top-leaderboard">
    <img src="https://placehold.co/320x100.png?text=Iklan+320x100" alt="Iklan">
</div>

<div class="content-box">
    <div class="page-description">
        <h2>Galeri Gambar Bokep</h2>
        <p>Koleksi album foto bokep terbaru dan terlengkap.</p>
    </div>
    <div class="video-grid">
        <?php if ($albums): 
            $album_count = 0;
            foreach($albums as $album): 
                $album_count++;
        ?>
            <div class="video-card">
                <a href="<?php echo BASE_URL; ?>/album/<?php echo htmlspecialchars($album['slug']); ?>"><img src="<?php echo BASE_URL . '/' . htmlspecialchars($album['cover_image_url']); ?>" alt="<?php echo htmlspecialchars($album['title']); ?>" loading="lazy"></a>
                <h3><a href="<?php echo BASE_URL; ?>/album/<?php echo htmlspecialchars($album['slug']); ?>"><?php echo htmlspecialchars($album['title']); ?></a></h3>
            </div>
        <?php 
            // --- LOGIKA IKLAN RESPONSIVE ---
            // Iklan untuk mobile setelah album ke-8 dan ke-16
            if ($album_count % 8 == 0 && $album_count != 24): ?>
                <div class="ad-slot-in-feed ad-mobile-only">
                    <img src="https://placehold.co/300x100.png?text=Iklan+Mobile+300x100" alt="Iklan">
                </div>
            <?php endif;
            // Iklan untuk desktop setelah album ke-12
            if ($album_count == 12): ?>
                <div class="ad-slot-in-feed ad-desktop-only">
                    <img src="https://placehold.co/300x100.png?text=Iklan+Desktop+300x100" alt="Iklan">
                </div>
            <?php endif; ?>
        <?php endforeach; else: ?>
            <p>Belum ada album yang diunggah.</p>
        <?php endif; ?>
    </div>

    <!-- Iklan Bawah 300x250 -->
    <div class="ad-slot-bottom-rectangle">
        <img src="https://placehold.co/300x250.png?text=Iklan+300x250" alt="Iklan">
    </div>

    <?php echo generate_pagination($total_pages, $current_page, BASE_URL . '/gambar-bokep'); ?>
</div>

<?php require 'partials/footer.php'; ?>

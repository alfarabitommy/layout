<?php
$album_stmt = $conn->prepare("SELECT * FROM photo_albums WHERE slug = ? AND publish_at <= NOW()");
$album_stmt->execute([$album_slug]);
$album = $album_stmt->fetch(PDO::FETCH_ASSOC);

if (!$album) { http_response_code(404); require '404.php'; exit(); }

$photos_stmt = $conn->prepare("SELECT * FROM photos WHERE album_id = ?");
$photos_stmt->execute([$album['id']]);
$photos = $photos_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Album: " . htmlspecialchars($album['title']);
require 'partials/header.php';
?>
<style>
/* CSS untuk Lightbox */
.lightbox { display: none; position: fixed; z-index: 999; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.9); justify-content: center; align-items: center; }
.lightbox-content { max-width: 90%; max-height: 80%; }
.lightbox .close { position: absolute; top: 15px; right: 35px; color: #f1f1f1; font-size: 40px; font-weight: bold; cursor: pointer; }
.lightbox .download { position: absolute; top: 15px; right: 85px; color: #f1f1f1; font-size: 20px; padding: 10px; text-decoration: none; background: #333; border-radius: 5px; }
</style>

<div class="content-box">
    <div class="page-description">
        <h2><?php echo htmlspecialchars($album['title']); ?></h2>
    </div>
    <div class="photo-grid">
        <?php 
        $photo_count = 0;
        foreach($photos as $photo): 
            $photo_count++;
        ?>
            <div class="photo-item">
                <img src="<?php echo BASE_URL . '/' . htmlspecialchars($photo['image_url']); ?>" onclick="openLightbox(this.src)">
            </div>
        <?php 
            // Sisipkan iklan 300x100 setelah gambar ke-5
            if ($photo_count == 5): ?>
                <div class="ad-slot-in-feed">
                    <img src="https://placehold.co/300x100.png?text=Iklan+300x100" alt="Iklan">
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <!-- Iklan 300x250 di bawah grid foto -->
    <div class="ad-slot-bottom-rectangle">
        <img src="https://placehold.co/300x250.png?text=Iklan+300x250" alt="Iklan">
    </div>
</div>

<!-- Lightbox HTML -->
<div id="myLightbox" class="lightbox">
    <span class="close" onclick="closeLightbox()">&times;</span>
    <a id="downloadLink" class="download" href="#" download>Download</a>
    <img class="lightbox-content" id="lightboxImg">
</div>

<script>
// JavaScript untuk Lightbox
function openLightbox(src) {
    document.getElementById('myLightbox').style.display = 'flex';
    document.getElementById('lightboxImg').src = src;
    document.getElementById('downloadLink').href = src;
}
function closeLightbox() {
    document.getElementById('myLightbox').style.display = 'none';
}
</script>

<?php require 'partials/footer.php'; ?>

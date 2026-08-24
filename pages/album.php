<?php
$album_stmt = $conn->prepare("SELECT * FROM photo_albums WHERE slug = ? AND publish_at <= NOW()");
$album_stmt->execute([$album_slug]);
$album = $album_stmt->fetch(PDO::FETCH_ASSOC);

if (!$album) { http_response_code(404); require '404.php'; exit(); }

$photos_stmt = $conn->prepare("SELECT * FROM photos WHERE album_id = ?");
$photos_stmt->execute([$album['id']]);
$photos = $photos_stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Album: " . $album['title'];
// OpenGraph — gambar sampul album
if (!empty($album['cover_image_url'])) {
    $og_image = get_thumbnail_url($album['cover_image_url']);
}
require 'partials/header.php';
?>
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
                <img src="<?php echo get_thumbnail_url($photo['image_url']); ?>" alt="<?php echo htmlspecialchars($album['title']); ?> - Foto <?php echo $photo_count; ?>" loading="lazy" onclick="openLightbox(this.src)">
            </div>
        <?php 
            // Sisipkan iklan 300x100 setelah gambar ke-5 (dinamis)
            if ($photo_count == 5): ?>
                <?php render_ad_slot('album_infeed_300x100', 'ad-slot-in-feed'); ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

    <!-- Iklan 300x250 di bawah grid foto (dinamis) -->
    <?php render_ad_slot('album_bottom_rectangle', 'ad-slot-bottom-rectangle'); ?>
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

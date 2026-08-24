<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit(); }
// PERUBAHAN 1: Memuat file config dan functions
require '../includes/config.php';
require '../includes/db.php';
require '../includes/functions.php';

function createSlug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    if (empty($text)) { return 'album-' . time(); }
    return $text;
}

$album_id = $_GET['id'] ?? 0;
if (!$album_id) { header('Location: manage_gallery.php'); exit(); }

// Proses semua form jika disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- LOGIKA 1: UPDATE INFO ALBUM ---
    if (isset($_POST['update_album_info'])) {
        $new_title = $_POST['title'];
        $new_slug = createSlug($new_title);
        $meta_description = $_POST['meta_description']; // Ambil data meta description

        $album_stmt = $conn->prepare("SELECT cover_image_url FROM photo_albums WHERE id = ?");
        $album_stmt->execute([$album_id]);
        $current_album = $album_stmt->fetch(PDO::FETCH_ASSOC);
        $cover_image_path = $current_album['cover_image_url'];

        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
            if ($cover_image_path && strpos($cover_image_path, 'http') !== 0 && file_exists("../" . $cover_image_path)) {
                unlink("../" . $cover_image_path);
            }
            $target_dir = "../uploads/gallery/";
            $file_name = uniqid() . '-' . basename($_FILES["cover_image"]["name"]);
            $target_file = $target_dir . $file_name;
            if (move_uploaded_file($_FILES["cover_image"]["tmp_name"], $target_file)) {
                $cover_image_path = "uploads/gallery/" . $file_name;
            }
        }
        
        $update_stmt = $conn->prepare("UPDATE photo_albums SET title = ?, slug = ?, cover_image_url = ?, meta_description = ? WHERE id = ?");
        $update_stmt->execute([$new_title, $new_slug, $cover_image_path, $meta_description, $album_id]);
    }

    // --- LOGIKA 2: TAMBAH FOTO BARU ---
    if (isset($_FILES['photos']) && !empty($_FILES['photos']['name'][0])) {
        $target_dir = "../uploads/gallery/";
        $stmt = $conn->prepare("INSERT INTO photos (album_id, image_url) VALUES (?, ?)");
        foreach ($_FILES['photos']['name'] as $key => $name) {
            if ($_FILES['photos']['error'][$key] == 0) {
                $file_name = uniqid() . '-' . basename($name);
                $target_file = $target_dir . $file_name;
                if (move_uploaded_file($_FILES["photos"]["tmp_name"][$key], $target_file)) {
                    $db_path = "uploads/gallery/" . $file_name;
                    $stmt->execute([$album_id, $db_path]);
                }
            }
        }
    }

    // --- LOGIKA 3: HAPUS FOTO ---
    if (isset($_POST['delete_photo'])) {
        $photo_id = $_POST['photo_id'];
        $photo_stmt = $conn->prepare("SELECT image_url FROM photos WHERE id = ?");
        $photo_stmt->execute([$photo_id]);
        $photo = $photo_stmt->fetch();
        if ($photo && file_exists("../" . $photo['image_url'])) {
            unlink("../" . $photo['image_url']);
        }
        $conn->prepare("DELETE FROM photos WHERE id = ? AND album_id = ?")->execute([$photo_id, $album_id]);
    }

    header("Location: edit_album.php?id=$album_id&status=updated");
    exit();
}

// Ambil data terbaru album dan foto-fotonya untuk ditampilkan
$album_stmt = $conn->prepare("SELECT * FROM photo_albums WHERE id = ?");
$album_stmt->execute([$album_id]);
$album = $album_stmt->fetch(PDO::FETCH_ASSOC);

$photos_stmt = $conn->prepare("SELECT * FROM photos WHERE album_id = ?");
$photos_stmt->execute([$album_id]);
$photos = $photos_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Album</title>
    <style>
        body { font-family: sans-serif; }
        .form-section { background-color: #f9f9f9; padding: 15px; margin-bottom: 20px; border: 1px solid #ddd; }
    </style>
</head>
<body>
    <h2>Edit Album: <?php echo htmlspecialchars($album['title']); ?></h2>
    <a href="manage_gallery.php">&laquo; Kembali ke Daftar Album</a>
    <hr>

    <!-- FORM UNTUK EDIT INFO ALBUM -->
    <div class="form-section">
        <h3>Edit Info Album</h3>
        <form method="post" enctype="multipart/form-data">
            <p>Judul Album: <br>
            <input type="text" name="title" value="<?php echo htmlspecialchars($album['title']); ?>" required size="50"></p>
            
            <!-- INPUT BARU UNTUK META DESCRIPTION -->
            <p>Meta Description: (Deskripsi singkat untuk Google, maks 155 karakter)<br>
            <textarea name="meta_description" rows="3" cols="50"><?php echo htmlspecialchars($album['meta_description'] ?? ''); ?></textarea></p>

            <!-- PERUBAHAN 2: Menampilkan gambar sampul saat ini -->
            <?php if (!empty($album['cover_image_url'])): ?>
            <p>Cover Saat Ini:<br>
            <img src="<?php echo get_thumbnail_url($album['cover_image_url']); ?>" style="max-width:200px; height:auto; border:1px solid #ddd;">
            </p>
            <?php endif; ?>

            <p>Ganti Gambar Sampul (Cover): (Kosongkan jika tidak ingin ganti)<br>
            <input type="file" name="cover_image"></p>
            <button type="submit" name="update_album_info">Update Info Album</button>
        </form>
    </div>

    <!-- FORM UNTUK TAMBAH FOTO -->
    <div class="form-section">
        <h3>Tambah Foto Baru (Bisa Pilih Banyak)</h3>
        <form method="post" enctype="multipart/form-data">
            <input type="file" name="photos[]" multiple><br><br>
            <button type="submit">Upload Foto</button>
        </form>
    </div>
    
    <hr>
    <h3>Foto di Album Ini</h3>
    <table border="1" cellpadding="5" style="width:100%;">
        <?php foreach($photos as $photo): ?>
        <tr>
            <td style="width:150px;"><img src="<?php echo get_thumbnail_url($photo['image_url']); ?>" style="max-width:150px; height:auto;"></td>
            <td>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="photo_id" value="<?php echo $photo['id']; ?>">
                    <button type="submit" name="delete_photo" onclick="return confirm('Hapus foto ini?');">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>

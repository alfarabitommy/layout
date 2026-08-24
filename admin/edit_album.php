<?php
require __DIR__ . '/_bootstrap.php';

$album_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$album_id) { header('Location: manage_gallery.php'); exit(); }

// Proses semua form jika disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Proteksi CSRF untuk semua form di halaman ini
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        header("Location: edit_album.php?id=$album_id&status=error");
        exit();
    }

    $new_uploaded_paths = [];          // file baru yang dipindahkan (hapus bila gagal)
    $files_to_delete_after_commit = []; // file lama yang diganti/dihapus (hapus hanya setelah commit)

    try {
        $conn->beginTransaction();

        // --- LOGIKA 1: UPDATE INFO ALBUM ---
        if (isset($_POST['update_album_info'])) {
            $new_title = trim($_POST['title'] ?? '');
            $new_slug = create_slug($new_title, 'album');
            $meta_description = $_POST['meta_description'] ?? '';

            $album_stmt = $conn->prepare("SELECT cover_image_url FROM photo_albums WHERE id = ?");
            $album_stmt->execute([$album_id]);
            $current_album = $album_stmt->fetch(PDO::FETCH_ASSOC);
            $old_cover_path = $current_album['cover_image_url'];
            $cover_image_path = $old_cover_path;

            if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
                $upload = validate_and_upload_image($_FILES['cover_image'], 'uploads/gallery');
                if ($upload['success']) {
                    $new_uploaded_paths[] = $upload['path'];
                    $cover_image_path = $upload['path'];
                }
            }

            $update_stmt = $conn->prepare("UPDATE photo_albums SET title = ?, slug = ?, cover_image_url = ?, meta_description = ? WHERE id = ?");
            $update_stmt->execute([$new_title, $new_slug, $cover_image_path, $meta_description, $album_id]);

            if ($cover_image_path !== $old_cover_path) {
                $files_to_delete_after_commit[] = $old_cover_path;
            }
        }

        // --- LOGIKA 2: TAMBAH FOTO BARU ---
        if (isset($_FILES['photos']) && !empty($_FILES['photos']['name'][0])) {
            $stmt = $conn->prepare("INSERT INTO photos (album_id, image_url) VALUES (?, ?)");
            foreach ($_FILES['photos']['name'] as $key => $name) {
                if (($_FILES['photos']['error'][$key] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    continue;
                }
                $file_item = [
                    'name'     => $_FILES['photos']['name'][$key],
                    'type'     => $_FILES['photos']['type'][$key],
                    'tmp_name' => $_FILES['photos']['tmp_name'][$key],
                    'error'    => $_FILES['photos']['error'][$key],
                    'size'     => $_FILES['photos']['size'][$key],
                ];
                $upload = validate_and_upload_image($file_item, 'uploads/gallery');
                if ($upload['success']) {
                    $new_uploaded_paths[] = $upload['path'];
                    $stmt->execute([$album_id, $upload['path']]);
                }
            }
        }

        // --- LOGIKA 3: HAPUS FOTO ---
        if (isset($_POST['delete_photo'])) {
            $photo_id = (int)($_POST['photo_id'] ?? 0);
            $photo_stmt = $conn->prepare("SELECT image_url FROM photos WHERE id = ? AND album_id = ?");
            $photo_stmt->execute([$photo_id, $album_id]);
            $photo = $photo_stmt->fetch();
            if ($photo) {
                // Hapus baris dulu; file dihapus setelah commit
                $conn->prepare("DELETE FROM photos WHERE id = ? AND album_id = ?")->execute([$photo_id, $album_id]);
                $files_to_delete_after_commit[] = $photo['image_url'];
            }
        }

        $conn->commit();

        // Commit sukses — baru hapus file lama yang diganti/dihapus
        foreach ($files_to_delete_after_commit as $path) {
            delete_uploaded_file($path);
        }

        header("Location: edit_album.php?id=$album_id&status=updated");
        exit();
    } catch (PDOException $e) {
        $conn->rollBack();
        // Bersihkan file baru yang gagal tersimpan (yatim)
        foreach ($new_uploaded_paths as $path) {
            delete_uploaded_file($path);
        }
        $status = is_duplicate_key_error($e) ? 'duplicate' : 'error';
        header("Location: edit_album.php?id=$album_id&status=$status");
        exit();
    }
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
    <?php
    $flash = $_GET['status'] ?? '';
    if ($flash === 'updated')        : ?><p style="color:green;">Album berhasil diperbarui.</p><?php
    elseif ($flash === 'deleted')    : ?><p style="color:green;">Foto berhasil dihapus.</p><?php
    elseif ($flash === 'duplicate')  : ?><p style="color:red;">Slug sudah digunakan. Gunakan judul yang berbeda.</p><?php
    elseif ($flash === 'error')      : ?><p style="color:red;">Terjadi kesalahan. Silakan coba lagi.</p><?php
    endif; ?>
    <a href="manage_gallery.php">&laquo; Kembali ke Daftar Album</a>
    <hr>

    <!-- FORM UNTUK EDIT INFO ALBUM -->
    <div class="form-section">
        <h3>Edit Info Album</h3>
        <form method="post" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <p>Judul Album: <br>
            <input type="text" name="title" value="<?php echo htmlspecialchars($album['title']); ?>" required size="50"></p>
            
            <p>Meta Description: (Deskripsi singkat untuk Google, maks 155 karakter)<br>
            <textarea name="meta_description" rows="3" cols="50"><?php echo htmlspecialchars($album['meta_description'] ?? ''); ?></textarea></p>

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
            <?php echo csrf_field(); ?>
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
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="photo_id" value="<?php echo $photo['id']; ?>">
                    <button type="submit" name="delete_photo" onclick="return confirm('Hapus foto ini?');">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>

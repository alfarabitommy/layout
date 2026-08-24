<?php
require __DIR__ . '/_bootstrap.php';

// Hanya terima POST dengan token CSRF yang valid.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    header('Location: manage_gallery.php?status=error');
    exit();
}

$album_id = (int)($_POST['id'] ?? 0);
if ($album_id <= 0) {
    header('Location: manage_gallery.php');
    exit();
}

try {
    $conn->beginTransaction();

    // 1. Ambil semua path gambar dari album yang akan dihapus
    $photos_stmt = $conn->prepare("SELECT image_url FROM photos WHERE album_id = ?");
    $photos_stmt->execute([$album_id]);
    $photos_to_delete = $photos_stmt->fetchAll(PDO::FETCH_COLUMN);

    // 2. Ambil path gambar sampul (cover)
    $album_stmt = $conn->prepare("SELECT cover_image_url FROM photo_albums WHERE id = ?");
    $album_stmt->execute([$album_id]);
    $album_cover = $album_stmt->fetchColumn();

    // 3. Hapus data dari database (baris photos ikut terhapus otomatis
    //    via FK fk_photos_album CASCADE; DELETE eksplisit tetap aman).
    $conn->prepare("DELETE FROM photos WHERE album_id = ?")->execute([$album_id]);
    $conn->prepare("DELETE FROM photo_albums WHERE id = ?")->execute([$album_id]);

    $conn->commit();

    // 4. Hapus FILE HANYA setelah commit sukses — jika DB gagal, jangan
    //    tinggalkan baris yang menunjuk ke file yang sudah hilang.
    foreach ($photos_to_delete as $image_path) {
        delete_uploaded_file($image_path);
    }
    delete_uploaded_file($album_cover);

    header("Location: manage_gallery.php?status=deleted");
    exit();
} catch (PDOException $e) {
    $conn->rollBack();
    header("Location: manage_gallery.php?status=error");
    exit();
}

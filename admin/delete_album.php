<?php
session_start();

// 1. Pastikan admin sudah login
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// 2. Pastikan ada ID album yang dikirim
if (!isset($_GET['id'])) {
    header('Location: manage_gallery.php');
    exit();
}

require '../includes/db.php';

$album_id = $_GET['id'];

try {
    $conn->beginTransaction();

    // 3. Ambil semua path gambar dari album yang akan dihapus
    $photos_stmt = $conn->prepare("SELECT image_url FROM photos WHERE album_id = ?");
    $photos_stmt->execute([$album_id]);
    $photos_to_delete = $photos_stmt->fetchAll(PDO::FETCH_COLUMN);

    // 4. Hapus semua file foto dari server
    foreach ($photos_to_delete as $image_path) {
        if ($image_path && file_exists("../" . $image_path)) {
            unlink("../" . $image_path);
        }
    }

    // 5. Ambil path gambar sampul (cover)
    $album_stmt = $conn->prepare("SELECT cover_image_url FROM photo_albums WHERE id = ?");
    $album_stmt->execute([$album_id]);
    $album_cover = $album_stmt->fetchColumn();

    // 6. Hapus file gambar sampul (cover) dari server
    if ($album_cover && file_exists("../" . $album_cover)) {
        unlink("../" . $album_cover);
    }

    // 7. Hapus semua data foto dari tabel 'photos'
    $conn->prepare("DELETE FROM photos WHERE album_id = ?")->execute([$album_id]);

    // 8. Hapus data album dari tabel 'photo_albums'
    $conn->prepare("DELETE FROM photo_albums WHERE id = ?")->execute([$album_id]);

    $conn->commit();

    // 9. Arahkan kembali ke halaman kelola galeri
    header("Location: manage_gallery.php?status=deleted");
    exit();

} catch (PDOException $e) {
    $conn->rollBack();
    // Jika terjadi error, arahkan kembali dengan pesan error
    header("Location: manage_gallery.php?status=error");
    exit();
}
?>

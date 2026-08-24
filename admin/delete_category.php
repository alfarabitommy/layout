<?php
session_start();

// 1. Pastikan admin sudah login
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// 2. Pastikan ada ID yang dikirim
if (!isset($_GET['id'])) {
    header('Location: manage_category.php');
    exit();
}

require '../includes/db.php';

$id = $_GET['id'];

try {
    // 3. Siapkan dan jalankan perintah DELETE
    // Catatan: Video yang menggunakan kategori ini akan memiliki category_id = NULL
    // karena aturan ON DELETE SET NULL di database kita.
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);

    // 4. Arahkan kembali ke halaman kelola kategori
    header("Location: manage_category.php?status=deleted");
    exit();

} catch (PDOException $e) {
    // Jika terjadi error, arahkan kembali dengan pesan error
    header("Location: manage_category.php?status=error");
    exit();
}
?>

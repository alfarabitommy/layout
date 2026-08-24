<?php
session_start();

// 1. Pastikan admin sudah login
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// 2. Pastikan ada ID yang dikirim
if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

require '../includes/db.php';

$id = $_GET['id'];

try {
    // 3. Siapkan dan jalankan perintah DELETE
    $stmt = $conn->prepare("DELETE FROM videos WHERE id = ?");
    $stmt->execute([$id]);

    // 4. Arahkan kembali ke dashboard setelah selesai
    header("Location: dashboard.php?status=deleted");
    exit();

} catch (PDOException $e) {
    // Jika terjadi error, arahkan kembali dengan pesan error
    header("Location: dashboard.php?status=error");
    exit();
}
?>
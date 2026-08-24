<?php
require __DIR__ . '/_bootstrap.php';

// Hanya terima POST dengan token CSRF yang valid.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    header('Location: manage_category.php?status=error');
    exit();
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: manage_category.php');
    exit();
}

try {
    // Baris video_categories untuk kategori ini terhapus otomatis
    // melalui FK fk_vc_category (ON DELETE CASCADE). Video TIDAK ikut
    // terhapus dan tetap memiliki kategori lain yang dimilikinya.
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: manage_category.php?status=deleted");
    exit();
} catch (PDOException $e) {
    header("Location: manage_category.php?status=error");
    exit();
}

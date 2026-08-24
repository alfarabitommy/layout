<?php
require __DIR__ . '/_bootstrap.php';

// Hanya terima POST dengan token CSRF yang valid.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    header('Location: dashboard.php?status=error');
    exit();
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: dashboard.php');
    exit();
}

try {
    // Hapus video; baris video_categories & video_tags ikut terhapus otomatis
    // melalui FK fk_vc_video / fk_vt_video (ON DELETE CASCADE).
    $stmt = $conn->prepare("DELETE FROM videos WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: dashboard.php?status=deleted");
    exit();
} catch (PDOException $e) {
    header("Location: dashboard.php?status=error");
    exit();
}

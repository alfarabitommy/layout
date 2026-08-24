<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();

// Hanya terima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

// Verifikasi CSRF login (token dikirim oleh form di login.php)
if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    header('Location: login.php?error=1');
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');

$stmt = $conn->prepare("SELECT id, password FROM admins WHERE username = ?");
$stmt->execute([$username]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if ($admin && password_verify($password, $admin['password'])) {
    // ANTI SESSION FIXATION: buang ID sesi lama, buat ID baru sebelum
    // menandai admin sebagai login.
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $admin['id'];
    header("Location: dashboard.php");
    exit();
}
// Throttle sederhana: perlambat brute-force percobaan login gagal.
usleep(250000);
header("Location: login.php?error=1");

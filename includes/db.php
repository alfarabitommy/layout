<?php
/**
 * File: /includes/db.php
 * Koneksi PDO berbasis environment. Kredensial DIAMBIL dari .env,
 * TIDAK pernah ditulis langsung di kode.
 */

require_once __DIR__ . '/env.php';
env_load(__DIR__ . '/..');

$db_host    = env('DB_HOST', 'localhost');
$db_name    = env('DB_NAME', 'db_layout');
$db_user    = env('DB_USER', 'root');
$db_pass    = env('DB_PASS', '');
$db_charset = env('DB_CHARSET', 'utf8mb4');

$dsn = "mysql:host={$db_host};dbname={$db_name};charset={$db_charset}";

try {
    $conn = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    if (env('APP_ENV', 'production') === 'development') {
        die('Koneksi Database Gagal: ' . htmlspecialchars($e->getMessage()));
    }
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('Terjadi kesalahan pada koneksi database.');
}

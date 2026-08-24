<?php
/**
 * File: /admin/_bootstrap.php
 * Bootstrap bersama untuk halaman admin yang WAJIB login.
 * Menggantikan boilerplate `session_start()` + guard + require yang
 * sebelumnya diduplikasi di setiap file admin.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';

secure_session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

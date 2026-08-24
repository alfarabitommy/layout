<?php
/**
 * File: /includes/config.php
 * Konfigurasi utama website — berbasis environment (.env / APP_ENV).
 */

require_once __DIR__ . '/env.php';
env_load(__DIR__ . '/..');

// 1. ERROR REPORTING — dikendalikan APP_ENV (development | production)
$app_env = env('APP_ENV', 'production');
if ($app_env === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
}

// 2. BASE URL — tanpa garis miring di akhir
define('BASE_URL', rtrim(env('BASE_URL', 'http://layout.test'), '/'));

// 3. NAMA SITUS — branding dinamis (logo, judul, footer, meta tag)
define('APP_NAME', env('APP_NAME', 'BokepAja'));

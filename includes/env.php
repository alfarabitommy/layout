<?php
/**
 * File: /includes/env.php
 * Loader .env minimal tanpa Composer (pure PHP 8).
 * Aturan: variabel environment asli (getenv/putenv) MENANG atas file .env.
 * File .env tidak wajib ada; jika hilang, gunakan getenv() atau default.
 */

function env_load(string $dir): void {
    $file = rtrim($dir, '/') . '/.env';
    if (!is_file($file) || !is_readable($file)) {
        return; // Tidak ada .env -> fallback ke environment asli
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue; // lewati kosong, komentar, baris tanpa '='
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        // Hapus tanda kutip pembungkus (single/double)
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'")
            && substr($value, -1) === $value[0]) {
            $value = substr($value, 1, -1);
        }
        if (getenv($key) === false) {          // env asli tidak boleh ditimpa
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

function env(string $key, string $default = ''): string {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

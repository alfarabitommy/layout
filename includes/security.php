<?php
/**
 * File: /includes/security.php
 * Helper keamanan ringan (pure PHP 8, zero-dependency) untuk area admin
 * dan halaman publik: session hardening + proteksi CSRF.
 */

/**
 * Mulai sesi dengan parameter cookie yang diperkeras.
 * Panggil SEKALI di awal request (bootstrap admin / login / logout).
 */
function secure_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Mengambil (atau membuat) token CSRF untuk sesi saat ini.
 *
 * @return string Token CSRF (hex, 64 karakter).
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan hidden input CSRF siap-pakai di dalam form.
 *
 * @return string HTML `<input type="hidden" name="csrf_token" ...>`.
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

/**
 * Verifikasi token CSRF secara timing-safe (hash_equals).
 *
 * @param string|null $token Token dari request (biasanya $_POST['csrf_token']).
 * @return bool true jika token valid.
 */
function csrf_verify(?string $token): bool {
    return is_string($token) && $token !== ''
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Verifikasi CSRF pada request POST; hentikan eksekusi dengan HTTP 419
 * jika token tidak ada / tidak valid.
 */
function csrf_require(): void {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        http_response_code(419);
        exit('Sesi tidak valid. Muat ulang halaman dan coba lagi.');
    }
}

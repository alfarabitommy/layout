<?php
/**
 * File: /includes/functions.php
 * Berisi fungsi-fungsi bantuan untuk proyek.
 */

/**
 * Menghasilkan URL thumbnail yang benar, baik dari link eksternal maupun file lokal.
 * @param string $path Path yang tersimpan di database.
 * @return string URL lengkap ke gambar thumbnail.
 */
function get_thumbnail_url($path) {
    if (empty($path)) {
        // URL ke gambar placeholder jika thumbnail kosong
        return 'https://placehold.co/600x400.png?text=No+Image';
    }
    // Jika path sudah merupakan URL lengkap, langsung kembalikan
    if (strpos($path, 'http') === 0) {
        return $path;
    }
    // Jika bukan, gabungkan dengan BASE_URL
    return BASE_URL . '/' . $path;
}

/**
 * Membuat slug URL yang aman dari teks bebas.
 * @param string $text            Teks sumber (biasanya judul/nama).
 * @param string $fallback_prefix Awalan saat slug kosong, mis. 'album', 'kategori'.
 * @return string Slug huruf kecil, hanya [a-z0-9-].
 */
function create_slug(string $text, string $fallback_prefix = 'item'): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    if ($text === '') {
        return $fallback_prefix . '-' . time();
    }
    return $text;
}

/**
 * Validasi + simpan file gambar secara aman.
 *
 * @param array  $file            Entri $_FILES[...] (bisa [] jika field tidak diisi).
 * @param string $target_subdir   Subdirektori relatif, mis. 'uploads/gallery' (tanpa trailing slash).
 * @param int    $max_bytes       Batas ukuran (default 5 MB).
 * @return array{success:bool, path?:string, error?:string}
 */
function validate_and_upload_image(array $file, string $target_subdir, int $max_bytes = 5242880): array {
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'Tidak ada file yang diunggah.'];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Gagal mengunggah file (kode error ' . (int)$file['error'] . ').'];
    }
    if ((int)$file['size'] > $max_bytes) {
        return ['success' => false, 'error' => 'Ukuran file maksimal ' . (int)round($max_bytes / 1048576) . ' MB.'];
    }

    // 1) Validasi MIME berdasarkan ISI file (bukan ekstensi dari user).
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        return ['success' => false, 'error' => 'Tipe file tidak diizinkan. Hanya JPG, PNG, atau WEBP.'];
    }
    $ext = $allowed[$mime];

    // 2) Pastikan benar-benar gambar yang dapat diproses.
    if (function_exists('getimagesize')) {
        $img = @getimagesize($file['tmp_name']);
        if ($img === false) {
            return ['success' => false, 'error' => 'File bukan gambar yang valid.'];
        }
    }

    // 3) Nama file acak aman; ekstensi diambil dari MIME terdeteksi, BUKAN dari nama asli.
    $target_dir = __DIR__ . '/../' . ltrim($target_subdir, '/');
    if (!is_dir($target_dir)) { mkdir($target_dir, 0755, true); }
    $new_name    = bin2hex(random_bytes(16)) . '.' . $ext;
    $target_path = rtrim($target_subdir, '/') . '/' . $new_name;

    if (!move_uploaded_file($file['tmp_name'], $target_dir . '/' . $new_name)) {
        return ['success' => false, 'error' => 'Gagal menyimpan file di server.'];
    }

    return ['success' => true, 'path' => $target_path];
}

/**
 * Hapus file media dengan aman — hanya menerima path relatif di dalam uploads/.
 * @param string|null $path Path tersimpan di DB (mis. "uploads/gallery/xxx.jpg").
 */
function delete_uploaded_file(?string $path): void {
    if (!$path || strpos($path, 'http') === 0) { return; }
    $clean = ltrim($path, '/');
    if (strpos($clean, 'uploads/') !== 0) { return; }

    // Normalisasi + pastikan file benar-benar berada DI DALAM uploads/
    // (menangkal path traversal seperti uploads/../ dan symlink keluar).
    $uploads_root = realpath(__DIR__ . '/../uploads');
    $abs = realpath(__DIR__ . '/../' . $clean);
    if ($uploads_root === false || $abs === false || strpos($abs, $uploads_root . '/') !== 0) {
        return;
    }
    if (is_file($abs)) { unlink($abs); }
}

/**
 * Deteksi error duplicate-entry MariaDB/MySQL (SQLSTATE 23000, kode 1062).
 */
function is_duplicate_key_error(PDOException $e): bool {
    return $e->getCode() === '23000'
        || (is_array($e->errorInfo) && (int)($e->errorInfo[1] ?? 0) === 1062);
}
?>
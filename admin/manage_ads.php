<?php
require __DIR__ . '/_bootstrap.php';

/**
 * admin/manage_ads.php — Dynamic Ad Manager.
 *
 * Mengelola slot iklan dinamis (tabel `ads`): admin dapat menempel script
 * jaringan iklan (JuicyAds, ExoClick, PopAds) atau HTML/JS kustom ke setiap
 * slot, mengaktifkan/menonaktifkan slot, dan mengubah judul slot.
 *
 * `ad_code` dikeluarkan mentah (tanpa escaping) oleh render_ad_slot() —
 * konten ini HANYA bisa ditulis oleh admin yang sudah login (trust model
 * sama dengan videos.embed_code).
 */

// Whitelist 19 kunci slot standar (harus sinkron dengan migration 006)
$KNOWN_SLOT_KEYS = [
    'home_top_leaderboard',
    'home_infeed_mobile',
    'home_infeed_desktop',
    'home_bottom_rectangle',
    'category_top_leaderboard',
    'category_infeed_mobile',
    'category_infeed_desktop',
    'category_bottom_rectangle',
    'watch_top_mobile_1',
    'watch_top_mobile_2',
    'watch_infeed_300x100',
    'watch_bottom_rectangle',
    'watch_sidebar',
    'gallery_top_leaderboard',
    'gallery_infeed_mobile',
    'gallery_infeed_desktop',
    'gallery_bottom_rectangle',
    'album_infeed_300x100',
    'album_bottom_rectangle',
];

// --- LOGIKA SAAT FORM DISUBMIT (POST + CSRF) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        header("Location: manage_ads.php?status=error");
        exit();
    }

    $slot_key = $_POST['slot_key'] ?? '';
    if (!in_array($slot_key, $KNOWN_SLOT_KEYS, true)) {
        header("Location: manage_ads.php?status=error");
        exit();
    }

    $title     = trim($_POST['title'] ?? '');
    $ad_code   = (string)($_POST['ad_code'] ?? '');
    $is_active = !empty($_POST['is_active']) ? 1 : 0;

    try {
        $stmt = $conn->prepare("UPDATE ads SET title = ?, ad_code = ?, is_active = ? WHERE slot_key = ?");
        $stmt->execute([$title, $ad_code, $is_active, $slot_key]);
        header("Location: manage_ads.php?status=saved");
    } catch (PDOException $e) {
        header("Location: manage_ads.php?status=error");
    }
    exit();
}

// Ambil semua slot untuk ditampilkan
$all_slots = $conn->query("SELECT * FROM ads ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$slot_by_key = [];
foreach ($all_slots as $slot) {
    $slot_by_key[$slot['slot_key']] = $slot;
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Kelola Iklan</title>
    <style>
        body { font-family: sans-serif; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; vertical-align: top; }
        th { background-color: #f2f2f2; }
        .slot-form { background-color: #f9f9f9; border: 1px solid #ddd; padding: 10px; }
        textarea { width: 100%; font-family: monospace; font-size: 12px; }
        .badge-active { color: green; font-weight: bold; }
        .badge-inactive { color: #888; }
        .hint { font-size: 12px; color: #666; }
        .mono { font-family: monospace; }
    </style>
</head>
<body>

<h2>Kelola Iklan (Dynamic Ad Manager)</h2>
<?php
$flash = $_GET['status'] ?? '';
if ($flash === 'saved')   : ?><p style="color:green;">Slot iklan berhasil disimpan.</p><?php
elseif ($flash === 'error'): ?><p style="color:red;">Terjadi kesalahan. Silakan coba lagi.</p><?php
endif; ?>
<a href="dashboard.php">&laquo; Kembali ke Dashboard</a>
<hr>

<p class="hint">
    Tempel script jaringan iklan (JuicyAds, ExoClick, PopAds) atau HTML/JS kustom ke kolom
    <strong>Kode Iklan</strong>. Kode dikeluarkan mentah (tanpa escaping) di halaman publik.
    Slot yang <strong>nonaktif</strong> atau berisi kode kosong tidak menghasilkan output apa pun.
</p>

<table>
    <thead>
        <tr>
            <th style="width:180px;">Slot Key</th>
            <th style="width:220px;">Judul</th>
            <th>Kode Iklan (ad_code)</th>
            <th style="width:90px;">Status</th>
            <th style="width:150px;">Terakhir Diubah</th>
            <th style="width:80px;">Simpan</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($KNOWN_SLOT_KEYS as $key): ?>
            <?php $slot = $slot_by_key[$key] ?? null; ?>
            <?php if (!$slot) continue; ?>
            <tr>
                <td class="mono"><?php echo htmlspecialchars($slot['slot_key']); ?></td>
                <td>
                    <form method="post" action="manage_ads.php" class="slot-form">
                        <input type="hidden" name="slot_key" value="<?php echo htmlspecialchars($slot['slot_key']); ?>">
                        <?php echo csrf_field(); ?>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($slot['title']); ?>" style="width:100%;">
                </td>
                <td>
                        <textarea name="ad_code" rows="4" placeholder="<script> ... </script> atau HTML kustom"><?php echo htmlspecialchars($slot['ad_code'] ?? ''); ?></textarea>
                </td>
                <td>
                        <label><input type="checkbox" name="is_active" value="1" <?php echo (int)$slot['is_active'] === 1 ? 'checked' : ''; ?>> Aktif</label>
                </td>
                <td class="hint"><?php echo date('d M Y, H:i', strtotime($slot['updated_at'])); ?></td>
                <td>
                        <button type="submit">Simpan</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>

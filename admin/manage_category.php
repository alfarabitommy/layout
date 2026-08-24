<?php
require __DIR__ . '/_bootstrap.php';

$category = null;
$form_title = 'Tambah Kategori Baru';
$form_button_text = 'Simpan Kategori';

// --- LOGIKA UNTUK MODE EDIT ---
if (isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($category) {
        $form_title = 'Edit Kategori';
        $form_button_text = 'Update Kategori';
    }
}

// --- LOGIKA SAAT FORM DISUBMIT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Proteksi CSRF
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        header("Location: manage_category.php?status=error");
        exit();
    }

    $id   = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $slug = create_slug($name, 'kategori');

    try {
        if ($id) { // UPDATE
            $stmt = $conn->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $id]);
        } else { // INSERT
            $stmt = $conn->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
            $stmt->execute([$name, $slug]);
        }
        header("Location: manage_category.php?status=success");
    } catch (PDOException $e) {
        // UNIQUE categories.slug (Phase 2) — tampilkan pesan ramah, bukan 500.
        $status = is_duplicate_key_error($e) ? 'duplicate' : 'error';
        header("Location: manage_category.php?status=$status");
    }
    exit();
}

// Ambil semua kategori untuk ditampilkan di tabel
$all_categories = $conn->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Kelola Kategori</title>
    <style>
        body { font-family: sans-serif; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .form-container { background-color: #f9f9f9; padding: 15px; margin-bottom: 20px; border: 1px solid #ddd; }
    </style>
</head>
<body>

<h2>Kelola Kategori</h2>
<?php
$flash = $_GET['status'] ?? '';
if ($flash === 'success')        : ?><p style="color:green;">Kategori berhasil disimpan.</p><?php
elseif ($flash === 'deleted')    : ?><p style="color:green;">Kategori berhasil dihapus.</p><?php
elseif ($flash === 'duplicate')  : ?><p style="color:red;">Slug sudah digunakan. Gunakan nama yang berbeda.</p><?php
elseif ($flash === 'error')      : ?><p style="color:red;">Terjadi kesalahan. Silakan coba lagi.</p><?php
endif; ?>
<a href="dashboard.php">&laquo; Kembali ke Dashboard</a>
<hr>

<div class="form-container">
    <h3><?php echo $form_title; ?></h3>
    <form method="post" action="manage_category.php">
        <input type="hidden" name="id" value="<?php echo $category['id'] ?? ''; ?>">
        <?php echo csrf_field(); ?>
        Nama Kategori: 
        <input type="text" name="name" value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>" required>
        <button type="submit"><?php echo $form_button_text; ?></button>
    </form>
</div>

<h3>Daftar Kategori yang Sudah Ada</h3>
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nama</th>
            <th>Slug</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($all_categories as $cat): ?>
        <tr>
            <td><?php echo $cat['id']; ?></td>
            <td><?php echo htmlspecialchars($cat['name']); ?></td>
            <td><?php echo htmlspecialchars($cat['slug']); ?></td>
            <td>
                <a href="manage_category.php?id=<?php echo $cat['id']; ?>">Edit</a> | 
                <form method="post" action="delete_category.php" style="display:inline;" onsubmit="return confirm('Anda yakin ingin menghapus kategori ini? Video dalam kategori ini tidak akan terhapus, tetapi kategorinya akan dikosongkan.');">
                    <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit" style="color:red; background:none; border:none; cursor:pointer; text-decoration:underline;">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>

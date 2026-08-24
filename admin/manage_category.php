<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}
require '../includes/db.php';

// Fungsi untuk membuat slug dari nama kategori
function createSlug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    if (empty($text)) { return 'kategori-' . time(); }
    return $text;
}

$category = null;
$form_title = 'Tambah Kategori Baru';
$form_button_text = 'Simpan Kategori';

// --- LOGIKA UNTUK MODE EDIT ---
if (isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($category) {
        $form_title = 'Edit Kategori';
        $form_button_text = 'Update Kategori';
    }
}

// --- LOGIKA SAAT FORM DISUBMIT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $slug = createSlug($name);

    if ($id) { // Jika ada ID, berarti UPDATE
        $stmt = $conn->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
        $stmt->execute([$name, $slug, $id]);
    } else { // Jika tidak ada ID, berarti INSERT
        $stmt = $conn->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
        $stmt->execute([$name, $slug]);
    }
    // Arahkan kembali ke halaman ini untuk refresh daftar
    header("Location: manage_category.php?status=success");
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
<a href="dashboard.php">&laquo; Kembali ke Dashboard</a>
<hr>

<div class="form-container">
    <h3><?php echo $form_title; ?></h3>
    <form method="post" action="manage_category.php">
        <input type="hidden" name="id" value="<?php echo $category['id'] ?? ''; ?>">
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
                <a href="delete_category.php?id=<?php echo $cat['id']; ?>" onclick="return confirm('Anda yakin ingin menghapus kategori ini? Video dalam kategori ini tidak akan terhapus, tetapi kategorinya akan dikosongkan.');" style="color:red;">Hapus</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>

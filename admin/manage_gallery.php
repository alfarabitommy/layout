<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}
require '../includes/config.php';
require '../includes/db.php';
require '../includes/functions.php';
require_once __DIR__ . '/../includes/pagination.php';

function createSlug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    if (empty($text)) { return 'album-' . time(); }
    return $text;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_album'])) {
    $title = $_POST['title'];
    $slug = createSlug($title);
    $meta_description = $_POST['meta_description']; // Ambil data meta description
    $publish_at = !empty($_POST['publish_at']) ? $_POST['publish_at'] . ':00' : date('Y-m-d H:i:s');
    
    $cover_image_path = '';
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
        $target_dir = "../uploads/gallery/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0755, true); }
        $file_name = uniqid() . '-' . basename($_FILES["cover_image"]["name"]);
        $target_file = $target_dir . $file_name;
        if (move_uploaded_file($_FILES["cover_image"]["tmp_name"], $target_file)) {
            $cover_image_path = "uploads/gallery/" . $file_name;
        }
    }

    if (!empty($cover_image_path)) {
        $stmt = $conn->prepare("INSERT INTO photo_albums (title, slug, cover_image_url, meta_description, publish_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $slug, $cover_image_path, $meta_description, $publish_at]);
    }
    
    header("Location: manage_gallery.php?status=added");
    exit();
}

// --- LOGIKA FORM TAMBAH ALBUM BARU ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_album'])) {
    $title = $_POST['title'];
    $slug = createSlug($title);
    $publish_at = !empty($_POST['publish_at']) ? $_POST['publish_at'] : date('Y-m-d H:i:s');
    
    $cover_image_path = '';
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
        $target_dir = "../uploads/gallery/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0755, true); }
        $file_name = uniqid() . '-' . basename($_FILES["cover_image"]["name"]);
        $target_file = $target_dir . $file_name;
        if (move_uploaded_file($_FILES["cover_image"]["tmp_name"], $target_file)) {
            $cover_image_path = "uploads/gallery/" . $file_name;
        }
    }

    if (!empty($cover_image_path)) {
        $stmt = $conn->prepare("INSERT INTO photo_albums (title, slug, cover_image_url, publish_at) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $slug, $cover_image_path, $publish_at]);
    }
    
    header("Location: manage_gallery.php?status=added");
    exit();
}

// --- PENGATURAN FILTER, SORTING, & PAGINASI ---
$albums_per_page = 15;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $albums_per_page;

// --- LOGIKA FILTER & SORTING ---
$filter_conditions = [];
$filter_params = [];
$filter_query_string = '';

if (!empty($_GET['title'])) {
    $filter_conditions[] = "title LIKE :title";
    $filter_params[':title'] = '%' . $_GET['title'] . '%';
    $filter_query_string .= '&title=' . urlencode($_GET['title']);
}
if (!empty($_GET['date'])) {
    $filter_conditions[] = "DATE(publish_at) = :date";
    $filter_params[':date'] = $_GET['date'];
    $filter_query_string .= '&date=' . urlencode($_GET['date']);
}

$where_clause = !empty($filter_conditions) ? 'WHERE ' . implode(' AND ', $filter_conditions) : '';

$sort_option = $_GET['sort'] ?? 'newest';
$order_by_clause = 'ORDER BY publish_at DESC';
if ($sort_option === 'oldest') {
    $order_by_clause = 'ORDER BY publish_at ASC';
}
$filter_query_string .= '&sort=' . urlencode($sort_option);

// --- PENGAMBILAN DATA ---
$total_albums_req = $conn->prepare("SELECT COUNT(id) FROM photo_albums " . $where_clause);
$total_albums_req->execute($filter_params);
$total_albums = $total_albums_req->fetchColumn();
$total_pages = ceil($total_albums / $albums_per_page);

$sql = "SELECT id, title, cover_image_url, publish_at FROM photo_albums $where_clause $order_by_clause LIMIT :limit OFFSET :offset";
$stmt = $conn->prepare($sql);

foreach ($filter_params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', (int)$albums_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$stmt->execute();
$albums = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Kelola Galeri Foto</title>
    <style>
        body { font-family: sans-serif; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .thumbnail { max-width: 100px; max-height: 60px; }
        .form-container, .filter-form { background-color: #f9f9f9; padding: 15px; margin-bottom: 20px; border: 1px solid #ddd; }
        .pagination { margin-top: 20px; }
        .pagination a { margin: 0 5px; text-decoration: none; padding: 5px 10px; border: 1px solid #ccc; }
        .pagination a.active { font-weight: bold; background-color: #eee; }
    </style>
</head>
<body>
    <h2>Kelola Galeri Foto</h2>
    <a href="dashboard.php">&laquo; Kembali ke Dashboard</a><hr>

    <div class="form-container">
        <h3>Tambah Album Baru</h3>
        <form method="post" enctype="multipart/form-data">
            <p>Judul Album: <br><input type="text" name="title" required size="50"></p>
            <p>Gambar Sampul (Cover): <br><input type="file" name="cover_image" required></p>
            <!-- INPUT BARU UNTUK META DESCRIPTION -->
            <p>Meta Description: (Deskripsi singkat untuk Google, maks 155 karakter)<br>
            <textarea name="meta_description" rows="3" cols="50"></textarea></p>
            <p>Jadwal Tayang: (Kosongkan untuk tayang sekarang)<br><input type="datetime-local" name="publish_at"></p>
            <button type="submit" name="add_album">Simpan Album</button>
        </form>
    </div>

    <div class="filter-form">
        <h3>Filter Album</h3>
        <form method="get" action="manage_gallery.php" style="display: flex; gap: 15px; align-items: center;">
            <div>Judul: <input type="text" name="title" value="<?php echo htmlspecialchars($_GET['title'] ?? ''); ?>"></div>
            <div>Urutkan:
                <select name="sort">
                    <option value="newest" <?php if ($sort_option === 'newest') echo 'selected'; ?>>Paling Baru</option>
                    <option value="oldest" <?php if ($sort_option === 'oldest') echo 'selected'; ?>>Paling Lama</option>
                </select>
            </div>
            <div>Tanggal Upload: <input type="date" name="date" value="<?php echo htmlspecialchars($_GET['date'] ?? ''); ?>"></div>
            <div><button type="submit">Filter</button> <a href="manage_gallery.php">Reset</a></div>
        </form>
    </div>

    <h3>Daftar Album (Total: <?php echo $total_albums; ?>)</h3>
    <table>
        <thead><tr><th>No.</th><th>Thumbnail</th><th>Judul</th><th>Jadwal Tayang & Status</th><th>Aksi</th></tr></thead>
        <tbody>
            <?php if ($albums): $nomor = $offset + 1; foreach($albums as $album): ?>
            <tr>
                <td><?php echo $nomor++; ?></td>
                <td><img src="<?php echo get_thumbnail_url($album['cover_image_url']); ?>" alt="Thumbnail" class="thumbnail"></td>
                <td><?php echo htmlspecialchars($album['title']); ?></td>
                <td>
                    <?php 
                        echo date('d M Y, H:i', strtotime($album['publish_at']));
                        echo strtotime($album['publish_at']) <= time() ? '<br><strong style="color:green;">Diterbitkan</strong>' : '<br><strong style="color:orange;">Dijadwalkan</strong>';
                    ?>
                </td>
                <td>
                    <a href="edit_album.php?id=<?php echo $album['id']; ?>">Edit/Tambah Foto</a> |
                    <a href="delete_album.php?id=<?php echo $album['id']; ?>" onclick="return confirm('Yakin ingin menghapus album ini beserta semua fotonya?');" style="color:red;">Hapus</a>
                </td>
            </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="5">Tidak ada album yang ditemukan dengan filter ini.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php 
    $base_pagination_url = 'manage_gallery.php?' . ltrim($filter_query_string, '&');
    echo generate_pagination($total_pages, $current_page, $base_pagination_url); 
    ?>
</body>
</html>

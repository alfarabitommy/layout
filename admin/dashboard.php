<?php
require __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/pagination.php';

// --- PENGATURAN FILTER, SORTING, & PAGINASI ---
$videos_per_page = 15;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $videos_per_page;

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// --- LOGIKA FILTER & SORTING ---
$filter_conditions = [];
$filter_params = [];
$filter_query_string = '';

if (!empty($_GET['title'])) {
    $filter_conditions[] = "v.title LIKE :title";
    $filter_params[':title'] = '%' . $_GET['title'] . '%';
    $filter_query_string .= '&title=' . urlencode($_GET['title']);
}
if (!empty($_GET['category_id'])) {
    $filter_conditions[] = "v.id IN (SELECT video_id FROM video_categories WHERE category_id = :category_id)";
    $filter_params[':category_id'] = $_GET['category_id'];
    $filter_query_string .= '&category_id=' . urlencode($_GET['category_id']);
}
if (!empty($_GET['date'])) {
    $filter_conditions[] = "DATE(v.publish_at) = :date";
    $filter_params[':date'] = $_GET['date'];
    $filter_query_string .= '&date=' . urlencode($_GET['date']);
}

$where_clause = !empty($filter_conditions) ? 'WHERE ' . implode(' AND ', $filter_conditions) : '';

$sort_option = $_GET['sort'] ?? 'newest';
$order_by_clause = 'ORDER BY v.publish_at DESC';
if ($sort_option === 'oldest') {
    $order_by_clause = 'ORDER BY v.publish_at ASC';
}
$filter_query_string .= '&sort=' . urlencode($sort_option);

// --- PENGAMBILAN DATA ---
$total_videos_req = $conn->prepare("SELECT COUNT(DISTINCT v.id) FROM videos v LEFT JOIN video_categories vc ON v.id = vc.video_id " . $where_clause);
$total_videos_req->execute($filter_params);
$total_videos = $total_videos_req->fetchColumn();
$total_pages = ceil($total_videos / $videos_per_page);

$sql = "
    SELECT 
        v.id, v.title, v.thumbnail_url, v.publish_at,
        GROUP_CONCAT(c.name SEPARATOR ', ') as category_names
    FROM videos v
    LEFT JOIN video_categories vc ON v.id = vc.video_id
    LEFT JOIN categories c ON vc.category_id = c.id
    $where_clause
    GROUP BY v.id
    $order_by_clause
    LIMIT :limit OFFSET :offset
";
$stmt = $conn->prepare($sql);
foreach ($filter_params as $key => &$val) { $stmt->bindParam($key, $val); }
$stmt->bindValue(':limit', $videos_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <style>
        body { font-family: sans-serif; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .thumbnail { max-width: 100px; max-height: 60px; }
        .filter-form { background-color: #f9f9f9; padding: 15px; margin-bottom: 20px; border: 1px solid #ddd; display: flex; gap: 15px; align-items: center; flex-wrap: wrap;}
        .pagination { margin-top: 20px; }
        .pagination a { margin: 0 5px; text-decoration: none; padding: 5px 10px; border: 1px solid #ccc; }
        .pagination a.active { font-weight: bold; background-color: #eee; }
    </style>
</head>
<body>

<h2>Welcome, Admin!</h2>
<?php
$flash = $_GET['status'] ?? '';
if ($flash === 'saved')         : ?><p style="color:green;">Video berhasil disimpan.</p><?php
elseif ($flash === 'deleted')   : ?><p style="color:green;">Video berhasil dihapus.</p><?php
elseif ($flash === 'duplicate') : ?><p style="color:red;">Slug sudah digunakan. Gunakan judul yang berbeda.</p><?php
elseif ($flash === 'error')     : ?><p style="color:red;">Terjadi kesalahan. Silakan coba lagi.</p><?php
endif; ?>
<a href="manage_video.php">Tambah Video Baru</a> | 
<a href="manage_category.php">Kelola Kategori</a> | 
<a href="manage_gallery.php">Kelola Galeri</a> | 
<a href="manage_ads.php">Kelola Iklan</a> |
<form method="post" action="logout.php" style="display:inline;">
    <?php echo csrf_field(); ?>
    <button type="submit">Logout</button>
</form>
<hr>

<h3>Filter Video</h3>
<div class="filter-form">
    <form method="get" action="dashboard.php" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
        <div>
            <label for="title">Judul:</label><br>
            <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($_GET['title'] ?? ''); ?>">
        </div>
        <div>
            <label for="category_id">Kategori:</label><br>
            <select name="category_id" id="category_id">
                <option value="">-- Semua Kategori --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php if (isset($_GET['category_id']) && $_GET['category_id'] == $cat['id']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="sort">Urutkan:</label><br>
            <select name="sort" id="sort">
                <option value="newest" <?php if ($sort_option === 'newest') echo 'selected'; ?>>Paling Baru</option>
                <option value="oldest" <?php if ($sort_option === 'oldest') echo 'selected'; ?>>Paling Lama</option>
            </select>
        </div>
        <div>
            <label for="date">Tanggal Upload:</label><br>
            <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($_GET['date'] ?? ''); ?>">
        </div>
        <div>
            <br>
            <button type="submit">Filter</button>
            <a href="dashboard.php">Reset</a>
        </div>
    </form>
</div>

<h3>Daftar Video (Total: <?php echo $total_videos; ?>)</h3>
<table>
    <thead>
        <tr>
            <th>No.</th> <!-- PERUBAHAN 1 -->
            <th>Thumbnail</th>
            <th>Judul</th>
            <th>Kategori</th>
            <th>Jadwal Tayang & Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($videos): 
            $nomor = $offset + 1; // PERUBAHAN 2
            foreach($videos as $v): 
        ?>
        <tr>
            <td><?php echo $nomor++; ?></td> <!-- PERUBAHAN 3 -->
            <td>
                <?php if (!empty($v['thumbnail_url'])): ?>
                    <img src="<?php echo get_thumbnail_url($v['thumbnail_url']); ?>" alt="Thumbnail" class="thumbnail">
                <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($v['title']); ?></td>
            <td><?php echo htmlspecialchars($v['category_names'] ?? 'N/A'); ?></td>
            <td>
                <?php 
                    echo date('d M Y, H:i', strtotime($v['publish_at']));
                    echo strtotime($v['publish_at']) <= time() ? '<br><strong style="color:green;">Diterbitkan</strong>' : '<br><strong style="color:orange;">Dijadwalkan</strong>';
                ?>
            </td>
            <td>
                <a href="manage_video.php?id=<?php echo $v['id']; ?>">Edit</a> | 
                <form method="post" action="delete_video.php" style="display:inline;" onsubmit="return confirm('Anda yakin?');">
                    <input type="hidden" name="id" value="<?php echo $v['id']; ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit" style="color:red; background:none; border:none; cursor:pointer; text-decoration:underline;">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; else: ?>
            <tr><td colspan="6">Tidak ada video yang ditemukan.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php 
$base_pagination_url = 'dashboard.php?' . ltrim($filter_query_string, '&');
echo generate_pagination($total_pages, $current_page, $base_pagination_url); 
?>

</body>
</html>

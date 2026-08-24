<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit(); }
require '../includes/config.php';
require '../includes/db.php';
require '../includes/functions.php';

function createSlug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    if (empty($text)) { return 'n-a-' . time(); }
    return $text;
}

$video = null; 
$current_tags_str = ''; 
$page_title = 'Tambah Video Baru';
$current_categories = []; // Simpan ID kategori yang sudah terpilih

if (isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM videos WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $video = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($video) {
        $page_title = 'Edit Video: ' . htmlspecialchars($video['title']);
        // Ambil tags
        $tag_stmt = $conn->prepare("SELECT t.name FROM tags t JOIN video_tags vt ON t.id = vt.tag_id WHERE vt.video_id = ?");
        $tag_stmt->execute([$video['id']]);
        $tags = $tag_stmt->fetchAll(PDO::FETCH_COLUMN);
        $current_tags_str = implode(', ', $tags);

        // Ambil kategori yang sudah terpilih
        $cat_stmt = $conn->prepare("SELECT category_id FROM video_categories WHERE video_id = ?");
        $cat_stmt->execute([$video['id']]);
        $current_categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn->beginTransaction();
    try {
        $id = $_POST['id'];
        $title = $_POST['title'];
        $slug = createSlug($title);
        $embed = $_POST['embed_code'];
        $duration = $_POST['duration'];
        $meta_description = $_POST['meta_description'];
        $publish_at = !empty($_POST['publish_at']) ? $_POST['publish_at'] : date('Y-m-d H:i:s');
        
        $thumbnail_path = $_POST['existing_thumbnail'] ?? '';
        if (isset($_FILES['thumbnail_file']) && $_FILES['thumbnail_file']['error'] === UPLOAD_ERR_OK) {
            if ($thumbnail_path && strpos($thumbnail_path, 'http') !== 0 && file_exists("../" . $thumbnail_path)) {
                unlink("../" . $thumbnail_path);
            }
            $target_dir = "../uploads/videos/";
            if (!is_dir($target_dir)) { mkdir($target_dir, 0755, true); }
            $file_name = uniqid() . '-' . basename($_FILES["thumbnail_file"]["name"]);
            $target_file = $target_dir . $file_name;
            if (move_uploaded_file($_FILES["thumbnail_file"]["tmp_name"], $target_file)) {
                $thumbnail_path = "uploads/videos/" . $file_name;
            }
        }

        if ($id) { // Mode UPDATE
            $stmt = $conn->prepare("UPDATE videos SET title=?, slug=?, embed_code=?, thumbnail_url=?, duration=?, meta_description=?, publish_at=? WHERE id=?");
        $stmt->execute([$title, $slug, $embed, $thumbnail_path, $duration, $meta_description, $publish_at, $id]);
            $video_id = $id;
        } else { // Mode INSERT
            $stmt = $conn->prepare("INSERT INTO videos (title, slug, embed_code, thumbnail_url, duration, meta_description, publish_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $slug, $embed, $thumbnail_path, $duration, $meta_description, $publish_at]);
            $video_id = $conn->lastInsertId();
        }

        // --- LOGIKA BARU UNTUK KATEGORI GANDA ---
        $conn->prepare("DELETE FROM video_categories WHERE video_id = ?")->execute([$video_id]);
        if (!empty($_POST['categories']) && is_array($_POST['categories'])) {
            $cat_stmt = $conn->prepare("INSERT INTO video_categories (video_id, category_id) VALUES (?, ?)");
            foreach ($_POST['categories'] as $category_id) {
                $cat_stmt->execute([$video_id, (int)$category_id]);
            }
        }

        // --- Logika untuk memproses tags (tetap sama) ---
        $conn->prepare("DELETE FROM video_tags WHERE video_id = ?")->execute([$video_id]);
        if (!empty($_POST['tags'])) {
            $tags_input = array_filter(array_unique(array_map('trim', explode(',', $_POST['tags']))));
            foreach ($tags_input as $tag_name) {
                if (empty($tag_name)) continue;
                $tag_slug = createSlug($tag_name);
                $tag_stmt = $conn->prepare("SELECT id FROM tags WHERE slug = ?");
                $tag_stmt->execute([$tag_slug]);
                $tag = $tag_stmt->fetch();
                if ($tag) { $tag_id = $tag['id']; } 
                else {
                    $conn->prepare("INSERT INTO tags (name, slug) VALUES (?, ?)")->execute([$tag_name, $tag_slug]);
                    $tag_id = $conn->lastInsertId();
                }
                $conn->prepare("INSERT INTO video_tags (video_id, tag_id) VALUES (?, ?)")->execute([$video_id, $tag_id]);
            }
        }
        
        $conn->commit();
        header("Location: dashboard.php?status=saved");
        exit();
    } catch (Exception $e) { $conn->rollBack(); die("Error: " . $e->getMessage()); }
}

$all_categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo $page_title; ?></title>
    <style>
        .category-list { 
            max-height: 150px; 
            overflow-y: auto; 
            border: 1px solid #ccc; 
            padding: 10px; 
            background: white; 
        }
        .category-list label {
            display: block;
        }
    </style>
</head>
<body>
    <h2><?php echo $page_title; ?></h2>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo $video['id'] ?? ''; ?>">
        <input type="hidden" name="existing_thumbnail" value="<?php echo $video['thumbnail_url'] ?? ''; ?>">
        
        <p>Judul: <br><input type="text" name="title" value="<?php echo htmlspecialchars($video['title'] ?? ''); ?>" required size="50"></p>
        <p>Embed Code: <br><textarea name="embed_code" required rows="5" cols="50"><?php echo htmlspecialchars($video['embed_code'] ?? ''); ?></textarea></p>
        <p>Durasi: (Contoh: 02:00)<br><input type="text" name="duration" value="<?php echo htmlspecialchars($video['duration'] ?? ''); ?>" size="10"></p>
        <hr>
        <h3>Thumbnail</h3>
        <?php if (isset($video['thumbnail_url']) && !empty($video['thumbnail_url'])): ?>
            <p>Thumbnail Saat Ini:<br>
            <img src="<?php echo get_thumbnail_url($video['thumbnail_url']); ?>" style="max-width:200px; height:auto; border:1px solid #ddd;">
            </p>
        <?php endif; ?>
        <p>Upload Thumbnail: (Kosongkan jika tidak ingin ganti)<br><input type="file" name="thumbnail_file"></p>
        <hr>
        <p>Meta Description: (Deskripsi singkat untuk Google, maks 155 karakter)<br>
        <textarea name="meta_description" rows="3" cols="50"><?php echo htmlspecialchars($video['meta_description'] ?? ''); ?></textarea></p>
        <hr>
        <h3>Kategori</h3>
        <div class="category-list">
            <?php foreach ($all_categories as $cat): ?>
                <label>
                    <input type="checkbox" name="categories[]" value="<?php echo $cat['id']; ?>" <?php if (in_array($cat['id'], $current_categories)) echo 'checked'; ?>>
                    <?php echo htmlspecialchars($cat['name']); ?>
                </label>
            <?php endforeach; ?>
        </div>
        <hr>

        <p>Tags (pisahkan dengan koma): <br><input type="text" name="tags" value="<?php echo htmlspecialchars($current_tags_str); ?>" size="50"></p>
        <p>Jadwal Tayang: (Kosongkan untuk tayang sekarang)<br>
        <input type="datetime-local" name="publish_at" value="<?php echo isset($video['publish_at']) ? date('Y-m-d\TH:i', strtotime($video['publish_at'])) : ''; ?>">
        </p>
        
        <button type="submit">Simpan</button>
    </form>
    <br><a href="dashboard.php">Kembali ke Dashboard</a>
</body>
</html>

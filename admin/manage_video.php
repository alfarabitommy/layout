<?php
require __DIR__ . '/_bootstrap.php';

$video = null; 
$current_tags_str = ''; 
$page_title = 'Tambah Video Baru';
$current_categories = []; // Simpan ID kategori yang sudah terpilih

if (isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM videos WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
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
    // Proteksi CSRF
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        header("Location: dashboard.php?status=error");
        exit();
    }

    $conn->beginTransaction();
    try {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $slug = create_slug($title);
        $embed = $_POST['embed_code'] ?? '';
        $duration = $_POST['duration'] ?? '';
        $meta_description = $_POST['meta_description'] ?? '';
        $publish_at = !empty($_POST['publish_at']) ? $_POST['publish_at'] : date('Y-m-d H:i:s');

        // Ambil thumbnail lama dari DATABASE (bukan dari hidden field) —
        // menghilangkan vektor path traversal pada unlink. File lama hanya
        // dihapus SETELAH commit sukses (hindari data loss jika UPDATE gagal).
        $old_thumbnail_path = '';
        if ($id) {
            $old_stmt = $conn->prepare("SELECT thumbnail_url FROM videos WHERE id = ?");
            $old_stmt->execute([$id]);
            $old_thumbnail_path = (string)$old_stmt->fetchColumn();
        }
        $thumbnail_path = $old_thumbnail_path;
        $new_uploaded_path = null;

        if (isset($_FILES['thumbnail_file']) && $_FILES['thumbnail_file']['error'] === UPLOAD_ERR_OK) {
            $upload = validate_and_upload_image($_FILES['thumbnail_file'], 'uploads/videos');
            if ($upload['success']) {
                $new_uploaded_path = $upload['path'];
                $thumbnail_path = $new_uploaded_path;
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

        // --- LOGIKA KATEGORI GANDA ---
        $conn->prepare("DELETE FROM video_categories WHERE video_id = ?")->execute([$video_id]);
        if (!empty($_POST['categories']) && is_array($_POST['categories'])) {
            $cat_stmt = $conn->prepare("INSERT INTO video_categories (video_id, category_id) VALUES (?, ?)");
            foreach ($_POST['categories'] as $category_id) {
                $cat_stmt->execute([$video_id, (int)$category_id]);
            }
        }

        // --- LOGIKA TAGS ---
        $conn->prepare("DELETE FROM video_tags WHERE video_id = ?")->execute([$video_id]);
        if (!empty($_POST['tags'])) {
            $tags_input = array_filter(array_unique(array_map('trim', explode(',', $_POST['tags']))));
            foreach ($tags_input as $tag_name) {
                if ($tag_name === '') continue;
                $tag_slug = create_slug($tag_name);
                $tag_stmt = $conn->prepare("SELECT id FROM tags WHERE slug = ?");
                $tag_stmt->execute([$tag_slug]);
                $tag = $tag_stmt->fetch();
                if ($tag) {
                    $tag_id = $tag['id'];
                } else {
                    try {
                        $conn->prepare("INSERT INTO tags (name, slug) VALUES (?, ?)")->execute([$tag_name, $tag_slug]);
                        $tag_id = $conn->lastInsertId();
                    } catch (PDOException $e) {
                        if (!is_duplicate_key_error($e)) { throw $e; }
                        // Race: slug baru saja dibuat request lain — pakai id yang sudah ada
                        $tag_stmt = $conn->prepare("SELECT id FROM tags WHERE slug = ?");
                        $tag_stmt->execute([$tag_slug]);
                        $tag = $tag_stmt->fetch();
                        $tag_id = $tag['id'];
                    }
                }
                $conn->prepare("INSERT INTO video_tags (video_id, tag_id) VALUES (?, ?)")->execute([$video_id, $tag_id]);
            }
        }

        $conn->commit();

        // Sukses — baru hapus file thumbnail lama (jika diganti)
        if ($new_uploaded_path !== null) {
            delete_uploaded_file($old_thumbnail_path);
        }
        header("Location: dashboard.php?status=saved");
        exit();
    } catch (PDOException $e) {
        $conn->rollBack();
        // Bersihkan file baru yang gagal tersimpan (yatim)
        if ($new_uploaded_path !== null) {
            delete_uploaded_file($new_uploaded_path);
        }
        $status = is_duplicate_key_error($e) ? 'duplicate' : 'error';
        header("Location: dashboard.php?status=$status");
        exit();
    }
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
    <?php
    $flash = $_GET['status'] ?? '';
    if ($flash === 'saved')         : ?><p style="color:green;">Video berhasil disimpan.</p><?php
    elseif ($flash === 'duplicate') : ?><p style="color:red;">Slug sudah digunakan. Gunakan judul yang berbeda.</p><?php
    elseif ($flash === 'error')     : ?><p style="color:red;">Terjadi kesalahan. Silakan coba lagi.</p><?php
    endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo $video['id'] ?? ''; ?>">
        <?php echo csrf_field(); ?>
        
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

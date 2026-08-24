<?php
// File ini tidak memerlukan header atau footer, hanya logika PHP.
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Ambil parameter dari request
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$video_id = isset($_GET['video_id']) ? (int)$_GET['video_id'] : 0;
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
$limit = 20; // Jumlah video yang akan dimuat

if (!$category_id || !$video_id) {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode(['success' => false, 'data' => []]);
    exit;
}

// Ambil video terkait dari database.
// Relasi video-kategori bersifat many-to-many melalui tabel video_categories,
// jadi query harus JOIN ke tabel tersebut (kolom category_id tidak ada di videos).
$stmt = $conn->prepare("
    SELECT v.title, v.slug, v.thumbnail_url
    FROM videos v
    JOIN video_categories vc ON v.id = vc.video_id
    WHERE vc.category_id = :category_id
      AND v.id != :video_id
      AND v.publish_at <= NOW()
    GROUP BY v.id
    ORDER BY v.publish_at DESC
    LIMIT :limit OFFSET :offset
");

$stmt->bindValue(':category_id', $category_id, PDO::PARAM_INT);
$stmt->bindValue(':video_id', $video_id, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ubah path thumbnail menjadi URL lengkap (data JSON mentah, tanpa double-escape)
foreach ($videos as &$video) {
    $video['thumbnail_url'] = get_thumbnail_url($video['thumbnail_url']);
    $video['url'] = BASE_URL . '/nonton/' . $video['slug'];
}
unset($video);

// Kembalikan data dalam format JSON
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
echo json_encode(['success' => true, 'data' => $videos]);

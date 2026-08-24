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
    echo json_encode(['success' => false, 'data' => []]);
    exit;
}

// Ambil video terkait dari database
$stmt = $conn->prepare("
    SELECT title, slug, thumbnail_url 
    FROM videos 
    WHERE category_id = :category_id 
      AND id != :video_id 
      AND publish_at <= NOW()
    ORDER BY publish_at DESC 
    LIMIT :limit OFFSET :offset
");

$stmt->bindValue(':category_id', $category_id, PDO::PARAM_INT);
$stmt->bindValue(':video_id', $video_id, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ubah path thumbnail menjadi URL lengkap
foreach ($videos as &$video) {
    $video['thumbnail_url'] = get_thumbnail_url($video['thumbnail_url']);
    $video['url'] = BASE_URL . '/nonton/' . htmlspecialchars($video['slug']);
    $video['title'] = htmlspecialchars($video['title']);
}

// Kembalikan data dalam format JSON
header('Content-Type: application/json');
echo json_encode(['success' => true, 'data' => $videos]);

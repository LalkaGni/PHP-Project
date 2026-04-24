<?php

require __DIR__ . '/../app/Database.php';
require __DIR__ . '/../app/Like.php';
require_once __DIR__ . '/../app/Notification.php';

use App\Database;
use App\Like;
use App\Notification;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json');

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$itemId   = (int)($_POST['item_id']   ?? 0);
$itemType = trim($_POST['item_type'] ?? '');

$allowedTypes = ['artworks'];
if ($itemId <= 0 || !in_array($itemType, $allowedTypes, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid parameters']);
    exit;
}

$pdo       = Database::getInstance()->getConnection();
$likeModel = new Like($pdo);
$userId    = (int)$_SESSION['user']['id'];

$wasLiked = $likeModel->isLikedByUser($userId, $itemId, $itemType);

if ($wasLiked) {
    $likeModel->deleteLike($userId, $itemId, $itemType);
} else {
    $likeModel->addLike($userId, $itemId, $itemType);

    if ($itemType === 'artworks') {
        $aStmt = $pdo->prepare(
            "SELECT user_id, title FROM artworks WHERE id = :id LIMIT 1"
        );
        $aStmt->execute(['id' => $itemId]);
        $artwork = $aStmt->fetch(\PDO::FETCH_ASSOC);

        if ($artwork && (int)$artwork['user_id'] !== $userId) {
            $notif = new Notification($pdo);
            $notif->add(
                (int)$artwork['user_id'],
                $userId,
                'like',
                $itemId,
                $artwork['title']
            );
        }
    }
}

$count = $likeModel->getLikesCount($itemId, $itemType);

echo json_encode([
    'likes' => $count,
    'liked' => !$wasLiked,
]);

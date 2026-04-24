<?php

require_once __DIR__ . '/../lang/loader.php';
require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Comment.php';
require_once __DIR__ . '/../app/Notification.php';

use App\Database;
use App\Comment;
use App\Notification;

header('Content-Type: application/json; charset=utf-8');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user'])) {
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$action = $_POST['action'] ?? '';
$pdo    = Database::getInstance()->getConnection();

if ($action === 'add') {
    $itemType = $_POST['item_type'] ?? '';
    $itemId   = (int)($_POST['item_id'] ?? 0);
    $body     = trim($_POST['body'] ?? '');

    if (!in_array($itemType, ['artwork', 'profile'], true) || $itemId <= 0 || $body === '') {
        echo json_encode(['ok' => false, 'error' => 'Invalid data']);
        exit;
    }

    $comment  = new Comment($pdo);
    $fromUser = (int)$_SESSION['user']['id'];
    $newId    = $comment->add($fromUser, $itemType, $itemId, $body);

    if ($newId === 0) {
        echo json_encode(['ok' => false, 'error' => 'Could not save comment']);
        exit;
    }

    $notif = new Notification($pdo);
    if ($itemType === 'artwork') {
        $art = $pdo->prepare("SELECT user_id, title FROM artworks WHERE id = :id LIMIT 1");
        $art->execute(['id' => $itemId]);
        $row = $art->fetch(\PDO::FETCH_ASSOC);
        if ($row) {
            $notif->add((int)$row['user_id'], $fromUser, 'comment_artwork', $itemId, $row['title']);
        }
    } elseif ($itemType === 'profile') {
        $notif->add($itemId, $fromUser, 'comment_profile', $itemId, 'your profile');
    }

    $stmt = $pdo->prepare(
        "SELECT c.id, c.body, c.created_at, u.username, COALESCE(u.avatar,'') AS avatar
         FROM comments c JOIN users u ON c.user_id = u.id WHERE c.id = :id LIMIT 1"
    );
    $stmt->execute(['id' => $newId]);
    echo json_encode(['ok' => true, 'comment' => $stmt->fetch(\PDO::FETCH_ASSOC)]);
    exit;
}

if ($action === 'delete') {
    $commentId = (int)($_POST['comment_id'] ?? 0);
    if ($commentId <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Invalid ID']);
        exit;
    }

    $comment = new Comment($pdo);
    $isAdmin = ($_SESSION['user']['role'] === 'admin');
    $ok      = $comment->delete($commentId, (int)$_SESSION['user']['id'], $isAdmin);

    echo json_encode(['ok' => $ok]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Unknown action']);

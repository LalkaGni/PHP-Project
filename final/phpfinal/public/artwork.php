<?php

require_once __DIR__ . '/../lang/loader.php';
require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Artwork.php';
require_once __DIR__ . '/../app/Comment.php';

use App\Database;
use App\Artwork;
use App\Like;
use App\Comment;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();
$art = new Artwork($pdo);

$row = $art->getById($id);
if (!$row) {
    http_response_code(404);
    echo '<h1>404 — Not found</h1>';
    exit;
}

$ownerStmt = $pdo->prepare('SELECT email FROM users WHERE id = :id LIMIT 1');
$ownerStmt->execute(['id' => $row['user_id']]);
$ownerRow = $ownerStmt->fetch(\PDO::FETCH_ASSOC);
$row['email'] = $ownerRow ? $ownerRow['email'] : '';

$likeModel  = new Like($pdo);
$likesCount = $likeModel->getLikesCount($id, 'artworks');
$isLiked    = !empty($_SESSION['user'])
    ? $likeModel->isLikedByUser((int)$_SESSION['user']['id'], $id, 'artworks')
    : false;

$canManage = !empty($_SESSION['user']) && (
    (int)$_SESSION['user']['id'] === (int)$row['user_id']
    || $_SESSION['user']['role'] === 'admin'
);

$_SESSION['user_avatar'] = '';
if (!empty($_SESSION['user'])) {
    $userStmt = $pdo->prepare('SELECT COALESCE(avatar,\'\') AS avatar FROM users WHERE id = :id LIMIT 1');
    $userStmt->execute(['id' => $_SESSION['user']['id']]);
    $meRow = $userStmt->fetch(\PDO::FETCH_ASSOC);
    $_SESSION['user_avatar'] = $meRow ? $meRow['avatar'] : '';
}

$commentModel    = new Comment($pdo);
$artworkComments = $commentModel->getForItem('artwork', $id);

ob_start();
require __DIR__ . '/../views/artwork_detail.php';
$content = ob_get_clean();
require __DIR__ . '/../views/layout.php';

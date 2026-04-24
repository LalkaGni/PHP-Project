<?php

require_once __DIR__ . '/../lang/loader.php';
require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/User.php';
require_once __DIR__ . '/../app/Artwork.php';
require_once __DIR__ . '/../app/Message.php';
require_once __DIR__ . '/../app/Comment.php';
require_once __DIR__ . '/../app/BlogPost.php';

use App\Database;
use App\User;
use App\Artwork;
use App\Message;
use App\Like;
use App\Comment;
use App\BlogPost;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();

$artModel  = new Artwork($pdo);
$msgModel  = new Message($pdo);
$userModel = new User($pdo);

$profileId = isset($_GET['id']) ? (int)$_GET['id'] : (int)$_SESSION['user']['id'];
if ($profileId <= 0) {
    header('Location: index.php');
    exit;
}

$profileUser = $userModel->getById($profileId);
if (!$profileUser) {
    http_response_code(404);
    die('User not found');
}

$isOwn = ($profileId === (int)$_SESSION['user']['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwn && ($_POST['action'] ?? '') === 'update_profile') {
    $bio        = trim($_POST['bio'] ?? '');
    $avatarPath = null;

    if (!empty($_FILES['avatar']['name'])) {
        $f       = $_FILES['avatar'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo   = new finfo(FILEINFO_MIME_TYPE);
        $mime    = $finfo->file($f['tmp_name']);

        if (in_array($mime, $allowed, true) && $f['size'] <= 2 * 1024 * 1024) {
            $ext       = pathinfo($f['name'], PATHINFO_EXTENSION);
            $uploadDir = __DIR__ . '/uploads/avatars/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $filename = uniqid('avatar_') . '.' . $ext;
            if (move_uploaded_file($f['tmp_name'], $uploadDir . $filename)) {
                $avatarPath = 'uploads/avatars/' . $filename;
            }
        }
    }

    $userModel->updateProfile($profileId, $bio, $avatarPath);
    header('Location: profile.php?id=' . $profileId . '&saved=1');
    exit;
}

$myWorks    = $artModel->getByUser($profileId);
$likedWorks = $artModel->getLikedByUser($profileId);
$incoming   = $isOwn ? $msgModel->getIncomingForUser($profileId) : [];

$blogModel       = new BlogPost($pdo);
$blogPosts       = $blogModel->getByUser($profileId);

$commentModel    = new Comment($pdo);
$profileComments = $commentModel->getForItem('profile', $profileId);

$_SESSION['user_avatar'] = '';
if (!empty($_SESSION['user'])) {
    $me = $userModel->getById((int)$_SESSION['user']['id']);
    $_SESSION['user_avatar'] = $me['avatar'] ?? '';
}

ob_start();
require __DIR__ . '/../views/profile.php';
$content = ob_get_clean();
require __DIR__ . '/../views/layout.php';

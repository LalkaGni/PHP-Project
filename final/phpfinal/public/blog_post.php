<?php

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/BlogPost.php';

use App\Database;
use App\BlogPost;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$action  = $_POST['action'] ?? '';
$userId  = (int)$_SESSION['user']['id'];
$isAdmin = ($_SESSION['user']['role'] === 'admin');

if ($action === 'add') {
    $body     = trim($_POST['body'] ?? '');
    $filePath = $fileName = $fileSize = null;

    $f = $_FILES['attach'] ?? [];

    if (!empty($f['name'])) {
        if ($f['error'] === UPLOAD_ERR_INI_SIZE) {
            $_SESSION['blog_error'] = 'File exceeds server limit. Ask admin to increase upload_max_filesize in php.ini.';
            header('Location: profile.php?id=' . $userId . '&tab=blog');
            exit;
        }

        if ($f['error'] === UPLOAD_ERR_OK) {
            if ($f['size'] > 100 * 1024 * 1024) {
                $_SESSION['blog_error'] = 'File too large (max 100 MB).';
                header('Location: profile.php?id=' . $userId . '&tab=blog');
                exit;
            }

            $origName = basename($f['name']);
            $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

            if (in_array($ext, ['php','phtml','phar','php3','php4','php5','php7','phps','exe','sh','bat'], true)) {
                $ext = 'bin';
            }

            $uploadDir = __DIR__ . '/uploads/blog/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $savedName = uniqid('blog_', true) . '.' . $ext;
            if (move_uploaded_file($f['tmp_name'], $uploadDir . $savedName)) {
                $filePath = 'uploads/blog/' . $savedName;
                $fileName = $origName;
                $fileSize = (int)$f['size'];
            }
        }
    }

    $pdo  = Database::getInstance()->getConnection();
    $blog = new BlogPost($pdo);
    $blog->add($userId, $body, $filePath, $fileName, $fileSize);

    header('Location: profile.php?id=' . $userId . '&tab=blog');
    exit;
}

if ($action === 'delete') {
    $postId = (int)($_POST['post_id'] ?? 0);

    if ($postId > 0) {
        $pdo      = Database::getInstance()->getConnection();
        $blog     = new BlogPost($pdo);
        $filePath = $blog->delete($postId, $userId, $isAdmin);

        if ($filePath !== null) {
            $abs = __DIR__ . '/' . $filePath;
            if (is_file($abs)) {
                unlink($abs);
            }
        }
    }

    $referer = $_SERVER['HTTP_REFERER'] ?? 'profile.php?id=' . $userId . '&tab=blog';
    header('Location: ' . $referer);
    exit;
}

header('Location: index.php');
exit;

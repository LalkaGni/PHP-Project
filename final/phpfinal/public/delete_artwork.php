<?php

require __DIR__ . '/../app/Database.php';
require __DIR__ . '/../app/Artwork.php';

use App\Database;
use App\Artwork;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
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
    header('Location: index.php');
    exit;
}

if (!($_SESSION['user']['id'] == $row['user_id'] || $_SESSION['user']['role'] === 'admin')) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$art->delete($id);
header('Location: index.php');
exit;

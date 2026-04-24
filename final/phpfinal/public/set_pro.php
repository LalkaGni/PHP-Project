<?php

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/User.php';

use App\Database;
use App\User;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$targetId = (int)($_POST['target_user_id'] ?? 0);
$isPro    = (int)($_POST['is_pro'] ?? 0) === 1 ? 1 : 0;

if ($targetId > 0) {
    $pdo  = Database::getInstance()->getConnection();
    $user = new User($pdo);
    $user->setProStatus($targetId, (bool)$isPro);
}

header('Location: profile.php?id=' . $targetId);
exit;

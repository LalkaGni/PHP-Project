<?php

require __DIR__ . '/../app/Database.php';
require __DIR__ . '/../app/Message.php';

use App\Database;
use App\Message;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$receiver = (int)($_POST['receiver_id'] ?? 0);
$content  = trim($_POST['content'] ?? '');
if ($receiver <= 0 || $content === '') {
    header('Location: index.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();
$msg = new Message($pdo);
$msg->create((int)$_SESSION['user']['id'], $receiver, $content);

header('Location: index.php');
exit;

<?php

require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Notification.php';

use App\Database;
use App\Notification;

header('Content-Type: application/json; charset=utf-8');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user'])) {
    echo json_encode(['ok' => false]);
    exit;
}

$pdo   = Database::getInstance()->getConnection();
$notif = new Notification($pdo);
$notif->markAllRead((int)$_SESSION['user']['id']);

echo json_encode(['ok' => true]);

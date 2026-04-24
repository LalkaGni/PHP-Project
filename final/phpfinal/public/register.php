<?php

require_once __DIR__ . '/../lang/loader.php';
require __DIR__ . '/../app/Database.php';
require __DIR__ . '/../app/User.php';

use App\Database;
use App\User;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pdo       = Database::getInstance()->getConnection();
$userModel = new User($pdo);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $email    = $_POST['email']    ?? '';
    $password = $_POST['password'] ?? '';

    $res = $userModel->register($username, $email, $password);
    if ($res['success']) {
        header('Location: login.php');
        exit;
    }

    $errors = $res['errors'] ?? [];
}

ob_start();
require __DIR__ . '/../views/register.php';
$content = ob_get_clean();
require __DIR__ . '/../views/layout.php';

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
    $email    = $_POST['email']    ?? '';
    $password = $_POST['password'] ?? '';

    $res = $userModel->login($email, $password);
    if ($res['success']) {
        header('Location: index.php');
        exit;
    }

    $errors = $res['errors'] ?? [];
}

ob_start();
require __DIR__ . '/../views/login.php';
$content = ob_get_clean();
require __DIR__ . '/../views/layout.php';

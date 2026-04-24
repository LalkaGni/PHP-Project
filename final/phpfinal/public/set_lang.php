<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$lang = $_GET['lang'] ?? 'en';

if (in_array($lang, ['en', 'sk'], true)) {
    $_SESSION['lang'] = $lang;
}

$back = $_GET['back'] ?? '';
if ($back === '' || !str_starts_with($back, '/')) {
    $back = '/phpfinal/public/index.php';
}

header('Location: ' . $back);
exit;

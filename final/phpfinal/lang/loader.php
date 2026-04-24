<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$_activeLang = $_SESSION['lang'] ?? 'en';
if (!in_array($_activeLang, ['en', 'sk'], true)) {
    $_activeLang = 'en';
}

$_translations = require __DIR__ . '/' . $_activeLang . '.php';

if (!function_exists('t')) {
    function t(string $key): string
    {
        global $_translations;
        return $_translations[$key] ?? $key;
    }
}

if (!function_exists('currentLang')) {
    function currentLang(): string
    {
        return $_SESSION['lang'] ?? 'en';
    }
}

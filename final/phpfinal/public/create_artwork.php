<?php

require_once __DIR__ . '/../lang/loader.php';
require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Artwork.php';

use App\Database;
use App\Artwork;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$pdo      = Database::getInstance()->getConnection();
$artModel = new Artwork($pdo);

$softwareList = [
    'Blender', 'Maya', '3ds Max', 'Substance Painter', 'ZBrush',
    'Cinema 4D', 'Houdini', 'Marvelous Designer', 'Unreal Engine',
    'Unity', 'Marmoset Toolbag', 'Keyshot', 'Rhino', 'Mudbox',
];

$categoryList = [
    'Characters', 'Architecture', 'Vehicles', 'Environment', 'Weapons',
    'Animals', 'Props', 'Sci-Fi', 'Fantasy', 'Abstract',
];

$currencyList = ['USD' => '$ USD', 'EUR' => '€ EUR', 'UAH' => '₴ UAH'];

$errors              = [];
$selectedSoftware    = [];
$selectedCategory    = '';
$selectedDestination = 'gallery';
$selectedPrice       = '';
$selectedCurrency    = 'USD';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($title === '') {
        $errors[] = 'Название работы обязательно.';
    }

    $mainImageName = null;
    $mainFile      = $_FILES['main_image'] ?? [];

    if (empty($mainFile['name'])) {
        $errors[] = 'Главное изображение обязательно.';
    } else {
        $allowed  = ['image/jpeg', 'image/png', 'image/webp'];
        $maxBytes = 5 * 1024 * 1024;
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mime     = $finfo->file($mainFile['tmp_name']);

        if (!in_array($mime, $allowed, true)) {
            $errors[] = 'Главное изображение: допустимы только JPG, PNG, WebP.';
        } elseif ($mainFile['size'] > $maxBytes) {
            $errors[] = 'Главное изображение слишком большое (макс 5 MB).';
        } else {
            $ext           = strtolower(pathinfo($mainFile['name'], PATHINFO_EXTENSION));
            $mainImageName = uniqid('main_') . '.' . $ext;
            move_uploaded_file($mainFile['tmp_name'], __DIR__ . '/uploads/' . $mainImageName);
        }
    }

    $additionalNames = [];

    if (!empty($_FILES['additional_images']['name']) && is_array($_FILES['additional_images']['name'])) {
        $addFiles = $_FILES['additional_images'];

        $validIndexes = array_filter(
            array_keys($addFiles['name']),
            fn($i) => $addFiles['name'][$i] !== '' && $addFiles['error'][$i] === UPLOAD_ERR_OK
        );

        if (count($validIndexes) > 5) {
            $errors[]     = 'Допустимо не более 5 дополнительных изображений.';
            $validIndexes = array_slice($validIndexes, 0, 5);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        foreach ($validIndexes as $i) {
            $tmp  = $addFiles['tmp_name'][$i];
            $name = $addFiles['name'][$i];
            $size = $addFiles['size'][$i];
            $mime = $finfo->file($tmp);

            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $errors[] = "Доп. изображение «{$name}»: формат не поддерживается (JPG/PNG/WebP).";
                continue;
            }
            if ($size > 5 * 1024 * 1024) {
                $errors[] = "Доп. изображение «{$name}»: превышен размер 5 MB.";
                continue;
            }

            $ext               = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $fn                = uniqid('add_') . '.' . $ext;
            move_uploaded_file($tmp, __DIR__ . '/uploads/' . $fn);
            $additionalNames[] = $fn;
        }
    }

    $postedSoftware   = $_POST['software'] ?? [];
    $selectedSoftware = array_values(
        array_filter($postedSoftware, fn($s) => in_array($s, $softwareList, true))
    );

    $postedCategory   = $_POST['category'] ?? '';
    $selectedCategory = in_array($postedCategory, $categoryList, true) ? $postedCategory : '';

    $selectedDestination = ($_POST['destination'] ?? 'gallery') === 'shop' ? 'shop' : 'gallery';
    $isForSale           = ($selectedDestination === 'shop');
    $selectedCurrency    = array_key_exists($_POST['currency'] ?? '', $currencyList)
                           ? $_POST['currency'] : 'USD';
    $priceRaw            = trim($_POST['price'] ?? '');
    $selectedPrice       = $priceRaw;
    $price               = null;

    if ($isForSale) {
        $priceVal = (float)str_replace(',', '.', $priceRaw);
        if ($priceVal <= 0) {
            $errors[] = 'Укажите корректную цену (больше 0).';
        } else {
            $price = $priceVal;
        }
    }

    if (empty($errors)) {
        $id = $artModel->create(
            (int)$_SESSION['user']['id'],
            $title,
            $description,
            $mainImageName,
            $additionalNames,
            $selectedSoftware,
            $selectedCategory,
            $isForSale,
            $price,
            $selectedCurrency
        );
        header('Location: artwork.php?id=' . $id);
        exit;
    }
}

ob_start();
require __DIR__ . '/../views/create_artwork.php';
$content = ob_get_clean();
require __DIR__ . '/../views/layout.php';

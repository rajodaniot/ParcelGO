<?php
require_once __DIR__ . '/../../app/config/app.php';
// Shared <head> content. The page sets first:  $title = 'User List';  $css = ['admin.css'];
?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ParcelGo – <?= e($title ?? '') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Montserrat:wght@400;500;600;700;800&family=Alfa+Slab+One&display=swap" rel="stylesheet">
    <script src="<?= BASE_URL ?>/assets/js/theme.js"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">

<?php foreach ($css ?? [] as $file): ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/<?= e($file) ?>">

<?php endforeach; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dark.css">
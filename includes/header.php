<?php
/** @var string $pageTitle */
/** @var string $base  Kök dizine göre göreli yol ('' veya '../') */
$base = $base ?? '';
$activeNav = $activeNav ?? '';
$flash = flash();
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#161618">
    <title><?= e(($pageTitle ?? '') !== '' ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&family=JetBrains+Mono:wght@400;500&display=swap">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body>
<!-- Liquid glass zemini: camın kırdığı, yavaşça kayan gümüş ışık -->
<div class="liquid-bg" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
<div class="scroll-progress" id="scroll-progress" aria-hidden="true"></div>
<header class="site-header">
    <div class="header-inner glass">
        <a href="<?= $base ?>index.php" class="logo">SAMSUNG</a>

        <nav class="main-nav" id="main-nav" aria-label="Ana menü">
            <a href="<?= $base ?>index.php" class="<?= $activeNav === 'products' ? 'active' : '' ?>">Tüm ürünler</a>
            <?php foreach (CATEGORIES as $key => $label): ?>
                <a href="<?= $base ?>index.php?category=<?= e($key) ?>" class="<?= $activeNav === 'cat-' . $key ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php if (is_admin()): ?>
                <a href="<?= $base ?>admin/index.php" class="<?= $activeNav === 'admin' ? 'active' : '' ?>">Panel</a>
            <?php endif; ?>
        </nav>

        <div class="header-actions">
            <?php if (is_admin()): ?>
                <a href="<?= $base ?>admin/index.php" class="btn btn-small btn-ghost account-link">Panel</a>
            <?php else: ?>
                <a href="<?= $base ?>admin/login.php" class="btn btn-small btn-ghost account-link">Giriş</a>
            <?php endif; ?>
            <a href="<?= $base ?>favorites.php" class="btn btn-small fav-link" aria-label="Favoriler">
                <span aria-hidden="true">♥</span><span class="fav-link-text">Favoriler</span>
                <span class="fav-count" id="fav-count">0</span>
            </a>
            <button type="button" class="menu-toggle" id="menu-toggle" aria-label="Menü" aria-expanded="false" aria-controls="main-nav">
                <span></span><span></span>
            </button>
        </div>
    </div>
</header>
<main class="container">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

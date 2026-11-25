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
    <title><?= e(($pageTitle ?? '') !== '' ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="<?= $base ?>index.php" class="logo">SAMSUNG <span>Vitrin</span></a>
        <nav class="main-nav">
            <a href="<?= $base ?>index.php" class="<?= $activeNav === 'products' ? 'active' : '' ?>">Ürünler</a>
            <?php foreach (CATEGORIES as $key => $label): ?>
                <a href="<?= $base ?>index.php?category=<?= e($key) ?>" class="nav-cat <?= $activeNav === 'cat-' . $key ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <a href="<?= $base ?>favorites.php" class="fav-link <?= $activeNav === 'favorites' ? 'active' : '' ?>">♥ Favoriler <span class="fav-count" id="fav-count">0</span></a>
            <?php if (is_admin()): ?>
                <a href="<?= $base ?>admin/index.php" class="admin-link">Panel</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

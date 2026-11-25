<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

// Favoriler tarayıcıda (localStorage) tutulur. Sunucu tüm ürünlerin kartlarını
// gizli olarak basar; JavaScript yalnızca favorideki kartları gösterir.
$products = get_products();

$pageTitle = 'Favorilerim';
$activeNav = 'favorites';
require __DIR__ . '/includes/header.php';
?>

<section class="section-head">
    <p class="eyebrow">Favoriler</p>
    <h1 class="title">Senin <span class="ai-text">seçimlerin.</span></h1>
    <p class="muted">Favorilerin bu tarayıcıda saklanır.</p>
</section>

<div id="fav-empty" class="empty" hidden>
    <p>Henüz favori ürünün yok.</p>
    <a href="index.php" class="btn">Ürünlere göz at</a>
</div>

<div class="grid" id="fav-grid">
    <?php foreach ($products as $p): ?>
        <div class="fav-item" data-product-id="<?= (int)$p['id'] ?>" hidden><?= render_card($p) ?></div>
    <?php endforeach; ?>
</div>

<p><button type="button" class="btn btn-ghost" id="fav-clear" hidden>Tüm favorileri temizle</button></p>

<?php require __DIR__ . '/includes/footer.php'; ?>

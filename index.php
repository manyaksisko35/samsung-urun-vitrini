<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$filters = [
    'q'        => trim((string)($_GET['q'] ?? '')),
    'category' => array_key_exists((string)($_GET['category'] ?? ''), CATEGORIES) ? (string)$_GET['category'] : '',
    'min'      => is_numeric($_GET['min'] ?? null) ? (string)$_GET['min'] : '',
    'max'      => is_numeric($_GET['max'] ?? null) ? (string)$_GET['max'] : '',
    'sort'     => array_key_exists((string)($_GET['sort'] ?? ''), SORT_OPTIONS) ? (string)$_GET['sort'] : 'newest',
];

$all      = get_products();
$products = filter_products($all, $filters);
$prices   = array_map(fn($p) => (float)$p['price'], $all);

$pageTitle = $filters['category'] ? category_name($filters['category']) : 'Ürünler';
$activeNav = $filters['category'] ? 'cat-' . $filters['category'] : 'products';
require __DIR__ . '/includes/header.php';
?>

<?php if (!$filters['category'] && !$filters['q']): ?>
<section class="hero sg-ambient bleed amb-cyan">
    <div class="hero-glow" aria-hidden="true">
        <div class="hero-glow__halo"></div>
        <div class="hero-glow__ring"></div>
    </div>
    <p class="eyebrow hero-in">Galaxy ekosistemi</p>
    <h1 class="title title-hero hero-in hero-in--2">Galaxy <strong>Vitrin</strong></h1>
    <p class="hero-lead hero-in hero-in--3">Tüm Samsung ürünleri, <span class="ai-text">tek bir yerde.</span></p>
    <div class="hero-actions hero-in hero-in--4">
        <a href="#urunler" class="btn">Ürünleri keşfet</a>
        <a href="favorites.php" class="btn btn-ghost">Favorilerim</a>
    </div>
</section>
<?php endif; ?>

<section class="section-head" id="urunler">
    <p class="eyebrow"><?= $filters['category'] ? 'Kategori' : 'Ürünler' ?></p>
    <h2 class="title"><?php if ($filters['category']): ?><strong><?= e(category_name($filters['category'])) ?></strong><?php elseif ($filters['q']): ?>“<?= e($filters['q']) ?>” <strong>sonuçları</strong><?php else: ?>Hepsini <strong>keşfet.</strong><?php endif; ?></h2>
</section>

<div id="last-filter" class="last-filter" hidden>
    <span>Son kullandığın filtre: <strong id="last-filter-text"></strong></span>
    <a href="#" id="last-filter-apply" class="btn btn-small">Uygula</a>
    <button type="button" id="last-filter-clear" class="btn btn-small btn-ghost">Unut</button>
</div>

<div class="layout">
    <aside class="filters sg-card">
        <form method="get" action="index.php" id="filter-form">
            <p class="eyebrow">Filtrele</p>

            <label for="q">Ara</label>
            <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="ör. Galaxy S, 5G, OLED">

            <label for="category">Kategori</label>
            <select id="category" name="category">
                <option value="">Tümü</option>
                <?php foreach (CATEGORIES as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $filters['category'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>

            <label>Fiyat aralığı (₺)</label>
            <div class="row-2">
                <input type="number" name="min" min="0" step="1" value="<?= e($filters['min']) ?>" placeholder="<?= $prices ? (int)floor(min($prices)) : 'En az' ?>" aria-label="En düşük fiyat">
                <input type="number" name="max" min="0" step="1" value="<?= e($filters['max']) ?>" placeholder="<?= $prices ? (int)ceil(max($prices)) : 'En çok' ?>" aria-label="En yüksek fiyat">
            </div>

            <label for="sort">Sırala</label>
            <select id="sort" name="sort">
                <?php foreach (SORT_OPTIONS as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-block">Uygula</button>
            <a href="index.php?reset=1" class="btn btn-ghost btn-block" id="filter-reset">Temizle</a>
        </form>
    </aside>

    <section class="results">
        <p class="result-count"><?= count($products) ?> ürün bulundu</p>
        <?php if (!$products): ?>
            <div class="empty">
                <?php if (!$all): ?>
                    <p>Henüz ürün eklenmedi.</p>
                <?php else: ?>
                    <p>Uygun ürün bulunamadı. Filtreleri değiştirip tekrar deneyin.</p>
                    <a href="index.php?reset=1" class="btn">Filtreleri temizle</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="grid">
                <?php foreach ($products as $p): ?>
                    <?= render_card($p) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

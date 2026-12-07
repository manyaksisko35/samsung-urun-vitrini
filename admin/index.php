<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$products = get_products();
$comments = get_comments();

$q   = trim((string)($_GET['q'] ?? ''));
$cat = array_key_exists((string)($_GET['category'] ?? ''), CATEGORIES) ? (string)$_GET['category'] : '';
$list = filter_products($products, ['q' => $q, 'category' => $cat, 'sort' => 'newest']);

$commentCounts = [];
foreach ($comments as $c) {
    $commentCounts[$c['product_id']] = ($commentCounts[$c['product_id']] ?? 0) + 1;
}

$base = '../';
$activeNav = 'admin';
$pageTitle = 'Yönetim paneli';
$adminPage = 'products';
require __DIR__ . '/../includes/header.php';
?>

<div class="admin-wrap">
    <h1 class="title title-page">Yönetim paneli</h1>
    <?php require __DIR__ . '/_nav.php'; ?>

    <div class="stats">
        <div class="stat"><b><?= count($products) ?></b>Ürün</div>
        <div class="stat"><b><?= count(array_unique(array_column($products, 'category'))) ?></b>Kategori</div>
        <div class="stat"><b><?= count($comments) ?></b>Yorum</div>
        <div class="stat"><b><?= count(array_filter($comments, fn($c) => $c['status'] === 'pending')) ?></b>Onay bekleyen yorum</div>
    </div>

    <form method="get" class="row-2" style="max-width:560px;margin-bottom:16px">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Ürün ara" aria-label="Ürün ara">
        <select name="category" aria-label="Kategori" onchange="this.form.submit()">
            <option value="">Tüm kategoriler</option>
            <?php foreach (CATEGORIES as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $cat === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th></th><th>Ürün</th><th>Kategori</th><th>Fiyat</th><th>Yorum</th><th>Güncelleme</th><th>İşlemler</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$list): ?>
                <tr><td colspan="7" class="muted"><?= $products ? 'Uygun ürün bulunamadı.' : 'Henüz ürün eklenmedi. "+ Yeni ürün" ile ekleyebilirsiniz.' ?></td></tr>
            <?php endif; ?>
            <?php foreach ($list as $p): ?>
                <tr>
                    <td><div class="thumb"><?= product_visual($p, '../') ?></div></td>
                    <td><a href="../product.php?id=<?= (int)$p['id'] ?>" target="_blank"><?= e($p['name']) ?></a></td>
                    <td><?= e(category_name($p['category'])) ?></td>
                    <td><?= format_price((float)$p['price']) ?></td>
                    <td><?= $commentCounts[$p['id']] ?? 0 ?></td>
                    <td><small><?= e(format_date($p['updated_at'] ?? $p['created_at'])) ?></small></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-small btn-ghost" href="product_form.php?id=<?= (int)$p['id'] ?>">Düzenle</a>
                            <form method="post" action="product_delete.php" data-confirm="&quot;<?= e($p['name']) ?>&quot; ve yorumları silinsin mi?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn btn-small btn-danger">Sil</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$product = find_product($id);
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Ürün bulunamadı';
    require __DIR__ . '/includes/header.php';
    echo '<div class="empty"><h1>Ürün bulunamadı</h1><a class="btn" href="index.php">Ürünlere dön</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$errors = [];
$old = ['name' => '', 'rating' => '5', 'text' => ''];

// Yorum gönderimi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = [
        'name'   => trim((string)($_POST['name'] ?? '')),
        'rating' => (string)($_POST['rating'] ?? ''),
        'text'   => trim((string)($_POST['text'] ?? '')),
    ];

    // Basit bot tuzağı: görünmeyen alan doluysa kaydetme
    $isBot = trim((string)($_POST['website'] ?? '')) !== '';

    if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 50) {
        $errors['name'] = 'İsim 2-50 karakter olmalı.';
    }
    $rating = (int)$old['rating'];
    if ($rating < 1 || $rating > 5) {
        $errors['rating'] = '1 ile 5 arasında puan seçin.';
    }
    if (mb_strlen($old['text']) < 5 || mb_strlen($old['text']) > 1000) {
        $errors['text'] = 'Yorum 5-1000 karakter olmalı.';
    }
    $last = $_SESSION['last_comment_at'] ?? 0;
    if (time() - $last < 30) {
        $errors['text'] = 'Çok hızlı yorum gönderiyorsunuz, biraz bekleyin.';
    }

    if (!$errors) {
        if (!$isBot) {
            $comments = get_comments();
            $comments[] = [
                'id'         => next_id('comments', $comments),
                'product_id' => $product['id'],
                'name'       => $old['name'],
                'rating'     => $rating,
                'text'       => $old['text'],
                'status'     => COMMENTS_REQUIRE_APPROVAL ? 'pending' : 'approved',
                'created_at' => date('c'),
            ];
            if (!save_comments($comments)) {
                flash('Yorum kaydedilemedi. data/ klasörünün yazma iznini kontrol edin.', 'error');
                redirect('product.php?id=' . $product['id'] . '#yorumlar');
            }
            $_SESSION['last_comment_at'] = time();
        }
        flash(COMMENTS_REQUIRE_APPROVAL
            ? 'Yorumunuz alındı, yönetici onayından sonra yayınlanacak.'
            : 'Yorumunuz yayınlandı. Teşekkürler!');
        redirect('product.php?id=' . $product['id'] . '#yorumlar');
    }
}

$comments = approved_comments_for($product['id']);
$summary  = rating_summary()[$product['id']] ?? null;

$related = array_filter(
    get_products(),
    fn($p) => $p['category'] === $product['category'] && $p['id'] !== $product['id']
);
$related = array_slice($related, 0, 4);

$pageTitle = $product['name'];
$activeNav = 'cat-' . $product['category'];
require __DIR__ . '/includes/header.php';
?>

<nav class="breadcrumb">
    <a href="index.php">Ürünler</a> ›
    <a href="index.php?category=<?= e($product['category']) ?>"><?= e(category_name($product['category'])) ?></a> ›
    <span><?= e($product['name']) ?></span>
</nav>

<article class="detail sg-ambient bleed amb-<?= e(ambient_for($product['category'])) ?>">
    <div class="detail-img card-img cat-<?= e($product['category']) ?>"><?= product_visual($product) ?></div>
    <div class="detail-info">
        <p class="eyebrow"><?= e(category_name($product['category'])) ?></p>
        <h1 class="title title-product"><?= e($product['name']) ?></h1>
        <div class="rating">
            <?php if ($summary): ?>
                <span class="stars"><?= stars($summary['avg']) ?></span>
                <?= number_format($summary['avg'], 1, ',', '') ?> / 5 · <?= $summary['count'] ?> yorum
            <?php else: ?>
                <span class="muted">Henüz değerlendirilmedi</span>
            <?php endif; ?>
        </div>
        <div class="price price-lg"><?= format_price((float)$product['price']) ?></div>
        <p class="lead"><?= e($product['short_description'] ?? '') ?></p>
        <button type="button" class="btn btn-ghost fav-toggle" data-fav="<?= (int)$product['id'] ?>" data-fav-label="1">♥ Favorilere ekle</button>

        <?php if (!empty($product['description'])): ?>
            <div class="description"><?= nl2br(e($product['description'])) ?></div>
        <?php endif; ?>
    </div>
</article>

<?php if (!empty($product['specs'])): ?>
<section class="panel">
    <p class="eyebrow">Özellikler</p>
    <h2 class="title">Teknik <strong>özellikler</strong></h2>
    <table class="specs">
        <?php foreach ($product['specs'] as $k => $v): ?>
            <tr><th><?= e($k) ?></th><td><?= e($v) ?></td></tr>
        <?php endforeach; ?>
    </table>
</section>
<?php endif; ?>

<section class="panel" id="yorumlar">
    <p class="eyebrow">Yorumlar · <?= count($comments) ?></p>
    <h2 class="title">Kullanıcılar <strong>ne diyor?</strong></h2>

    <?php if (!$comments): ?>
        <p class="muted">Bu ürün için henüz yorum yok. İlk yorumu sen yaz!</p>
    <?php endif; ?>
    <?php foreach ($comments as $c): ?>
        <div class="comment sg-card">
            <div class="comment-head">
                <strong><?= e($c['name']) ?></strong>
                <span class="stars"><?= stars((float)$c['rating']) ?></span>
                <small class="muted"><?= e(format_date($c['created_at'])) ?></small>
            </div>
            <p><?= nl2br(e($c['text'])) ?></p>
        </div>
    <?php endforeach; ?>

    <h3 class="form-title">Yorum yaz</h3>
    <form method="post" class="comment-form" novalidate>
        <?= csrf_field() ?>
        <div class="hp"><label>Web sitesi <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <label for="c-name">Adınız</label>
        <input id="c-name" name="name" maxlength="50" value="<?= e($old['name']) ?>" required>
        <?php if (isset($errors['name'])): ?><p class="error"><?= e($errors['name']) ?></p><?php endif; ?>

        <label for="c-rating">Puan</label>
        <select id="c-rating" name="rating">
            <?php for ($i = 5; $i >= 1; $i--): ?>
                <option value="<?= $i ?>" <?= $old['rating'] === (string)$i ? 'selected' : '' ?>><?= str_repeat('★', $i) ?> (<?= $i ?>)</option>
            <?php endfor; ?>
        </select>
        <?php if (isset($errors['rating'])): ?><p class="error"><?= e($errors['rating']) ?></p><?php endif; ?>

        <label for="c-text">Yorumunuz</label>
        <textarea id="c-text" name="text" rows="4" maxlength="1000" required><?= e($old['text']) ?></textarea>
        <?php if (isset($errors['text'])): ?><p class="error"><?= e($errors['text']) ?></p><?php endif; ?>

        <button type="submit" class="btn">Gönder</button>
    </form>
</section>

<?php if ($related): ?>
<section class="related">
    <p class="eyebrow">Keşfetmeye devam et</p>
    <h2 class="title">Benzer <strong>ürünler</strong></h2>
    <div class="grid">
        <?php foreach ($related as $p): ?>
            <?= render_card($p) ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

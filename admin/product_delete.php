<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$products = get_products();
$target = null;
$remaining = [];
foreach ($products as $p) {
    if ((int)$p['id'] === $id) {
        $target = $p;
    } else {
        $remaining[] = $p;
    }
}

if (!$target) {
    flash('Ürün bulunamadı.', 'error');
    redirect('index.php');
}

if (!save_products($remaining)) {
    flash('Ürün silinemedi. data/ klasörünün yazma iznini kontrol edin.', 'error');
    redirect('index.php');
}

// Ürüne ait yorumları ve yüklenmiş görseli de sil
save_comments(array_filter(get_comments(), fn($c) => (int)$c['product_id'] !== $id));
$img = $target['image'] ?? '';
if ($img !== '' && str_starts_with($img, UPLOAD_URL)) {
    @unlink(UPLOAD_DIR . '/' . basename($img));
}

flash('"' . $target['name'] . '" silindi.');
redirect('index.php');

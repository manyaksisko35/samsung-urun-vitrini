<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$existing = $id ? find_product($id) : null;
if ($id && !$existing) {
    flash('Ürün bulunamadı.', 'error');
    redirect('index.php');
}
$isEdit = $existing !== null;

$form = [
    'name'              => $existing['name'] ?? '',
    'category'          => $existing['category'] ?? '',
    'price'             => isset($existing['price']) ? (string)$existing['price'] : '',
    'short_description' => $existing['short_description'] ?? '',
    'description'       => $existing['description'] ?? '',
    'image'             => $existing['image'] ?? '',
    'specs'             => specs_to_text($existing['specs'] ?? []),
];
$errors = [];

// Gönderilen veri PHP'nin post_max_size sınırını aşarsa $_POST tamamen boş gelir.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('Gönderilen dosya çok büyük. Görsel en fazla 2 MB olabilir.', 'error');
    redirect('product_form.php' . ($id ? '?id=' . $id : ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($form as $k => $_) {
        $form[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $form['price'] = str_replace(',', '.', $form['price']);

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 120) {
        $errors['name'] = 'Ürün adı 2-120 karakter olmalı.';
    }
    if (!array_key_exists($form['category'], CATEGORIES)) {
        $errors['category'] = 'Geçerli bir kategori seçin.';
    }
    if (!is_numeric($form['price']) || (float)$form['price'] <= 0) {
        $errors['price'] = 'Fiyat 0\'dan büyük bir sayı olmalı.';
    }
    if (mb_strlen($form['short_description']) > 200) {
        $errors['short_description'] = 'Kısa açıklama en fazla 200 karakter olabilir.';
    }
    if ($form['image'] !== '' && !preg_match('#^(https?://|uploads/)#i', $form['image'])) {
        $errors['image'] = 'Görsel adresi http(s):// ile başlamalı.';
    }

    // Görsel yükleme (isteğe bağlı)
    $uploadedPath = null;
    $file = $_FILES['image_file'] ?? null;
    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            $errors['image_file'] = 'Görsel dosyası en fazla 2 MB olabilir. Daha küçük bir dosya seçin.';
        } elseif ($file['error'] === UPLOAD_ERR_PARTIAL) {
            $errors['image_file'] = 'Görsel yarım yüklendi. Lütfen tekrar deneyin.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors['image_file'] = 'Görsel yüklenemedi (sunucu hata kodu ' . (int)$file['error'] . '). Tekrar deneyin.';
        } elseif ($file['size'] > MAX_UPLOAD_BYTES) {
            $errors['image_file'] = 'Dosya en fazla 2 MB olabilir.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime] ?? null;
            if (!$ext || @getimagesize($file['tmp_name']) === false) {
                $errors['image_file'] = 'Yalnızca JPG, PNG, WEBP veya GIF yükleyebilirsiniz.';
            } elseif (!$errors) {
                if (!is_dir(UPLOAD_DIR)) {
                    mkdir(UPLOAD_DIR, 0775, true);
                }
                $name = bin2hex(random_bytes(8)) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
                    $uploadedPath = UPLOAD_URL . $name;
                } else {
                    $errors['image_file'] = 'Dosya kaydedilemedi. uploads/ klasörünün yazma iznini kontrol edin.';
                }
            }
        }
    }

    if (!$errors) {
        $products = get_products();
        $now = date('c');
        $newImage = $uploadedPath ?? $form['image'];

        $data = [
            'name'              => $form['name'],
            'category'          => $form['category'],
            'price'             => round((float)$form['price'], 2),
            'short_description' => $form['short_description'],
            'description'       => $form['description'],
            'image'             => $newImage,
            'specs'             => parse_specs($form['specs']),
            'updated_at'        => $now,
        ];

        if ($isEdit && !array_filter($products, fn($p) => (int)$p['id'] === $id)) {
            flash('Ürün bulunamadı; hiçbir değişiklik yapılmadı.', 'error');
            redirect('index.php');
        }
        if ($isEdit) {
            foreach ($products as &$p) {
                if ((int)$p['id'] === $id) {
                    $oldImage = $p['image'] ?? '';
                    $p = array_merge($p, $data);
                }
            }
            unset($p);
            // Değiştirilen eski yüklenmiş görseli sil
            if (!empty($oldImage) && $oldImage !== $newImage && str_starts_with($oldImage, UPLOAD_URL)) {
                @unlink(UPLOAD_DIR . '/' . basename($oldImage));
            }
        } else {
            $id = next_id('products', $products);
            $products[] = ['id' => $id] + $data + ['created_at' => $now];
        }

        if (save_products($products)) {
            flash($isEdit ? 'Ürün güncellendi.' : 'Ürün eklendi.');
            redirect('index.php');
        }
        $errors['general'] = 'Kayıt başarısız. data/ klasörünün yazma iznini kontrol edin.';
    }
}

$base = '../';
$activeNav = 'admin';
$pageTitle = $isEdit ? 'Ürünü düzenle' : 'Yeni ürün';
$adminPage = $isEdit ? '' : 'form';
require __DIR__ . '/../includes/header.php';

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<p class="error">' . e($errors[$key]) . '</p>' : '';
}
?>

<div class="admin-wrap">
    <h1 class="title title-page"><?= $isEdit ? 'Ürünü düzenle' : 'Yeni ürün ekle' ?></h1>
    <?php require __DIR__ . '/_nav.php'; ?>

    <?php if (isset($errors['general'])): ?><div class="alert alert-error"><?= e($errors['general']) ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="admin-form" novalidate>
        <?= csrf_field() ?>

        <label for="name">Ürün adı *</label>
        <input id="name" name="name" value="<?= e($form['name']) ?>" maxlength="120" required>
        <?= field_error($errors, 'name') ?>

        <div class="row-2">
            <div>
                <label for="category">Kategori *</label>
                <select id="category" name="category" required>
                    <option value="">Seçin</option>
                    <?php foreach (CATEGORIES as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $form['category'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'category') ?>
            </div>
            <div>
                <label for="price">Fiyat (₺) *</label>
                <input id="price" name="price" inputmode="decimal" placeholder="ör. 12999,90" value="<?= e($form['price']) ?>" required>
                <?= field_error($errors, 'price') ?>
            </div>
        </div>

        <label for="short_description">Kısa açıklama</label>
        <input id="short_description" name="short_description" maxlength="200" value="<?= e($form['short_description']) ?>">
        <?= field_error($errors, 'short_description') ?>

        <label for="description">Detaylı açıklama</label>
        <textarea id="description" name="description" rows="5"><?= e($form['description']) ?></textarea>

        <label for="specs">Teknik özellikler</label>
        <textarea id="specs" name="specs" rows="8" placeholder="Ekran: 6,8 inç Dynamic AMOLED 2X&#10;İşlemci: Snapdragon 8 Elite&#10;Batarya: 5000 mAh"><?= e($form['specs']) ?></textarea>
        <p class="hint">Her satıra bir özellik: <code>Özellik adı: Değer</code></p>

        <label for="image">Görsel adresi (URL)</label>
        <input id="image" name="image" type="url" value="<?= e($form['image']) ?>" placeholder="https://...">
        <?= field_error($errors, 'image') ?>

        <label for="image_file">veya görsel yükle</label>
        <input id="image_file" name="image_file" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
        <p class="hint">JPG/PNG/WEBP/GIF, en fazla 2 MB. Yüklenen dosya URL alanının yerine geçer. Görsel yoksa kategori ikonu gösterilir.</p>
        <?= field_error($errors, 'image_file') ?>

        <?php if ($isEdit && product_image_url($existing, '../')): ?>
            <p class="hint">Mevcut görsel:</p>
            <div class="thumb" style="width:120px;height:90px;border-radius:8px;overflow:hidden"><?= product_visual($existing, '../') ?></div>
        <?php endif; ?>

        <p style="margin-top:20px;display:flex;gap:8px">
            <button type="submit" class="btn"><?= $isEdit ? 'Kaydet' : 'Ekle' ?></button>
            <a href="index.php" class="btn btn-ghost">Vazgeç</a>
        </p>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

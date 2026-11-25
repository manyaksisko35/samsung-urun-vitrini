<?php
declare(strict_types=1);

// Genel ayarlar
define('SITE_NAME', 'Samsung Ürün Vitrini');

define('DATA_DIR', __DIR__ . '/../data');
define('PRODUCTS_FILE', DATA_DIR . '/products.json');
define('COMMENTS_FILE', DATA_DIR . '/comments.json');
define('UPLOAD_DIR', __DIR__ . '/../uploads');
define('UPLOAD_URL', 'uploads/');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);

// Yönetici bilgileri
// Varsayılan: kullanıcı "admin", şifre "admin123".
// Şifreyi değiştirmek için: php -r 'echo password_hash("YENI_SIFRE", PASSWORD_DEFAULT);'
// çıktısını aşağıdaki sabite yapıştırın.
define('ADMIN_USER', 'admin');
define('ADMIN_PASS_HASH', '$2y$10$7WJ0lCx5ZMP.fZbTS2zp1.6Tm3AY0.hmv1gl2Y1eE/mWMhxSI4C3C');

// Yorumlar yayına girmeden önce yönetici onayı gereksin mi?
define('COMMENTS_REQUIRE_APPROVAL', true);

const CATEGORIES = [
    'telefon'  => 'Telefon',
    'tablet'   => 'Tablet',
    'saat'     => 'Akıllı Saat',
    'kulaklik' => 'Kulaklık',
    'tv'       => 'Televizyon',
];

const SORT_OPTIONS = [
    'newest'     => 'En yeni',
    'price_asc'  => 'Fiyat: Artan',
    'price_desc' => 'Fiyat: Azalan',
    'name'       => 'İsim (A-Z)',
    'rating'     => 'En çok beğenilen',
];

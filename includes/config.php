<?php
declare(strict_types=1);

// Genel ayarlar
define('SITE_NAME', 'Samsung Ürün Vitrini');

define('DATA_DIR', __DIR__ . '/../data');
define('PRODUCTS_FILE', DATA_DIR . '/products.json');
define('COMMENTS_FILE', DATA_DIR . '/comments.json');
define('USERS_FILE', DATA_DIR . '/users.json');
define('IDS_FILE', DATA_DIR . '/ids.json');
define('UPLOAD_DIR', __DIR__ . '/../uploads');
define('UPLOAD_URL', 'uploads/');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);

// Yönetici hesabı data/users.json dosyasında, parolası password_hash ile saklanır.
// Deneme hesabı: kullanıcı "admin", şifre "admin123".
// Şifreyi değiştirmek için: php -r 'echo password_hash("YENI_SIFRE", PASSWORD_DEFAULT);'
// çıktısını users.json içindeki "password_hash" alanına yapıştırın.

// Yorumlar yayına girmeden önce yönetici onayı gereksin mi?
define('COMMENTS_REQUIRE_APPROVAL', true);

const CATEGORIES = [
    'telefon'  => 'Telefon',
    'tablet'   => 'Tablet',
    'saat'     => 'Akıllı Saat',
    'kulaklik' => 'Kulaklık',
];

const SORT_OPTIONS = [
    'newest'     => 'En yeni',
    'price_asc'  => 'Fiyat: Artan',
    'price_desc' => 'Fiyat: Azalan',
    'name'       => 'İsim (A-Z)',
    'rating'     => 'En çok beğenilen',
];

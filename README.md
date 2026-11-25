# Samsung Ürün Tanıtım Sitesi ve Yönetim Paneli

Veritabanı kullanmayan, verileri JSON dosyalarında tutan PHP projesi.
Ziyaretçiler ürünleri filtreler, favorilere ekler ve yorum yazar; yönetici panelden ürünleri ve yorumları yönetir.

## Çalıştırma

PHP 8.1 veya üzeri gerekir. Ek kütüphane yoktur.

```bash
cd samsung-urun-vitrini
php -S localhost:8000 router.php
```

Tarayıcıda: http://localhost:8000

Yönetim paneli: http://localhost:8000/admin/login.php
Kullanıcı adı **admin**, şifre **admin123**. Şifreyi değiştirmek için `includes/config.php` içindeki açıklamaya bakın.

> XAMPP/Apache kullanıyorsanız klasörü `htdocs` içine kopyalamanız yeterli. `router.php` yalnızca PHP'nin dahili sunucusu içindir; Apache'de `data/` ve `uploads/` klasörlerini `.htaccess` dosyaları korur.
> `data/` ve `uploads/` klasörlerinin web sunucusu tarafından yazılabilir olması gerekir.

## Klasör yapısı

```
samsung-urun-vitrini/
├── index.php            Ürün listesi + kategori / fiyat / arama filtresi + sıralama
├── product.php          Ürün detayı, teknik özellikler, yorumlar, yorum formu
├── favorites.php        Favoriler (localStorage)
├── router.php           Geliştirme sunucusu yönlendiricisi
├── includes/
│   ├── config.php       Ayarlar, kategoriler, yönetici bilgisi
│   ├── functions.php    JSON okuma/yazma, filtreleme, güvenlik yardımcıları
│   ├── header.php
│   └── footer.php
├── admin/
│   ├── login.php / logout.php
│   ├── index.php        Ürün listesi ve istatistikler
│   ├── product_form.php Ürün ekleme / düzenleme (görsel yükleme dahil)
│   ├── product_delete.php
│   └── comments.php     Yorum onaylama / kaldırma / silme
├── data/
│   ├── products.json    Ürünler
│   └── comments.json    Yorumlar
├── uploads/             Yüklenen ürün görselleri
└── assets/
    ├── css/style.css
    └── js/app.js        Favoriler ve son filtre (localStorage)
```

## Özellikler

**Ziyaretçi**
- Kategori, fiyat aralığı ve kelime aramasıyla filtreleme; fiyata, isme, puana veya tarihe göre sıralama
- Detay sayfasında teknik özellik tablosu, ortalama puan ve benzer ürünler
- 1-5 yıldız puanlı yorum (yönetici onayından sonra yayınlanır)
- Favoriler: `localStorage` içinde `ss_favorites` anahtarıyla saklanır
- Son filtre: `localStorage` içinde `ss_last_filter` anahtarıyla saklanır; ana sayfaya filtresiz dönüldüğünde "Uygula / Unut" seçeneği gösterilir

**Yönetici**
- Oturum açma (şifre `password_hash` ile saklanır, 5 hatalı denemeden sonra 60 sn bekleme)
- Ürün ekleme, düzenleme, silme; özellikler `Özellik: Değer` satırlarıyla girilir
- Görsel için URL ya da dosya yükleme (JPG/PNG/WEBP/GIF, en fazla 2 MB). Görsel yoksa kategori ikonu gösterilir
- Yorumları onaylama, yayından kaldırma, silme

**Güvenlik**
- Tüm çıktılar `htmlspecialchars` ile kaçışlanır (XSS)
- Tüm POST formlarında CSRF token
- JSON dosyalarına kilitli (`flock`) ve önce geçici dosyaya yazılarak kaydedilir
- Yorum formunda bot tuzağı ve 30 saniyelik gönderim sınırı
- Yüklenen dosyaların türü içeriğinden (`finfo`) kontrol edilir, rastgele isimle kaydedilir

## Veri formatı

`products.json`:
```json
{
  "id": 1,
  "name": "Galaxy S25 Ultra",
  "category": "telefon",
  "price": 74999,
  "short_description": "...",
  "description": "...",
  "image": "uploads/abc123.jpg",
  "specs": { "Ekran": "6,9 inç", "Batarya": "5000 mAh" },
  "created_at": "2026-11-01T00:00:00+00:00",
  "updated_at": "2026-11-01T00:00:00+00:00"
}
```

`comments.json`:
```json
{ "id": 1, "product_id": 1, "name": "Ayşe K.", "rating": 5, "text": "...", "status": "approved", "created_at": "..." }
```
`status`: `pending` (onay bekliyor) veya `approved` (yayında).

> Bu proje eğitim amaçlıdır; Samsung ile resmi bir bağlantısı yoktur. Fiyatlar örnek değerlerdir.

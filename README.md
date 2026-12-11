# Samsung Ürün Tanıtım Sitesi ve Yönetim Paneli

Veritabanı kullanmayan, verileri JSON dosyalarında tutan PHP projesi.
Ziyaretçiler ürünleri filtreler, favorilere ekler ve yorum yazar; yönetici panelden ürünleri ve yorumları yönetir.

## Çalıştırma

PHP 8.1 veya üzeri gerekir. Ek kütüphane ve veritabanı yoktur.

**XAMPP / MAMP ile (önerilen)**

1. Proje klasörünü `samsung-urun-vitrini` adıyla XAMPP'te `C:\xampp\htdocs\` (MAMP'ta `/Applications/MAMP/htdocs/`) içine kopyalayın.
2. XAMPP Control Panel'den **Apache**'yi başlatın.
3. Tarayıcıda açın: http://localhost/samsung-urun-vitrini/
   (MAMP varsayılan portu 8888'dir: http://localhost:8888/samsung-urun-vitrini/)
4. Yönetim paneli: http://localhost/samsung-urun-vitrini/admin/login.php

> `data/` ve `uploads/` klasörlerinin web sunucusu tarafından yazılabilir olması gerekir.
> Apache'de `data/`, `includes/` ve `uploads/` klasörlerini `.htaccess` dosyaları korur.

**PHP'nin dahili sunucusuyla (alternatif)**

```bash
cd samsung-urun-vitrini
php -S localhost:8000 router.php
```

Tarayıcıda: http://localhost:8000 — `router.php` bu modda `data/` ve `includes/` klasörlerine erişimi engeller.

## Deneme hesabı

Yalnızca bu projeye ait deneme hesabı:

| Kullanıcı adı | Şifre |
|---|---|
| `admin` | `admin123` |

Hesap `data/users.json` dosyasında tutulur; parola düz metin olarak değil `password_hash` ile oluşturulmuş hash olarak saklanır ve girişte `password_verify` ile doğrulanır. Şifreyi değiştirmek için:

```bash
php -r 'echo password_hash("YENI_SIFRE", PASSWORD_DEFAULT);'
```

çıktısını `data/users.json` içindeki `password_hash` alanına yapıştırın.

## Veri dosyaları (JSON)

| Dosya | İçerik |
|---|---|
| `data/products.json` | Ürünler (telefon, tablet, akıllı saat, kulaklık) |
| `data/comments.json` | Ürün yorumları |
| `data/users.json` | Yönetici hesabı (parola hash'li) |
| `data/ids.json` | Verilen en büyük ürün / yorum kimliği; silinen kaydın kimliği tekrar kullanılmaz |

Okuma ve yazmayı yalnızca PHP yapar (`includes/functions.php` → `read_json`, `write_json`). Bir dosya okunamazsa veya JSON bozuksa uygulama hata sayfası gösterir ve hiçbir veriyi değiştirmez; mevcut veri boş listeyle ezilmez.

## localStorage'da saklanan tercihler

- `ss_favorites`: Favori ürünlerin kimlikleri. Sayfa yeniden açıldığında favori kalpleri, üst menüdeki favori sayısı ve Favoriler sayfası bu değerden oluşturulur.
- `ss_last_filter`: Son kullanılan filtre (arama, kategori, fiyat, sıralama). Ana sayfa filtresiz açıldığında "Son kullandığın filtre" kutusuyla tekrar uygulanabilir.

Parola, parola hash'i veya giriş yetkisi localStorage'da saklanmaz; giriş durumu PHP oturumunda (session) tutulur.

## Bilinen eksikler

- Tek bir yönetici hesabı vardır; üyelik / kayıt ekranı yoktur (rehbere göre zorunlu değildir).
- Ürün verileri ve fiyatlar Samsung Türkiye sitesinden Aralık 2026'da alınmıştır; sonradan otomatik güncellenmez.
- Favoriler yalnızca o tarayıcıda saklanır, cihazlar arasında taşınmaz.

## Klasör yapısı

```
samsung-urun-vitrini/
├── index.php            Ürün listesi + kategori / fiyat / arama filtresi + sıralama
├── product.php          Ürün detayı, teknik özellikler, yorumlar, yorum formu
├── favorites.php        Favoriler (localStorage)
├── router.php           Geliştirme sunucusu yönlendiricisi
├── includes/
│   ├── config.php       Ayarlar ve kategoriler
│   ├── functions.php    JSON okuma/yazma, filtreleme, güvenlik yardımcıları
│   ├── header.php
│   └── footer.php
├── admin/
│   ├── login.php / logout.php
│   ├── index.php        Ürün listesi ve istatistikler
│   ├── product_form.php Ürün ekleme / düzenleme (görsel yükleme dahil)
│   ├── product_delete.php
│   └── comments.php     Yorum onaylama / kaldırma / silme
├── data/                (web'den erişime kapalı)
│   ├── products.json    Ürünler
│   ├── comments.json    Yorumlar
│   ├── users.json       Yönetici hesabı (parola hash'li)
│   └── ids.json         Kimlik sayaçları
├── uploads/             Yüklenen ürün görselleri
└── assets/
    ├── css/style.css
    └── js/app.js        Favoriler ve son filtre (localStorage)
```

## Tasarım

Arayüz "liquid glass" tasarım dilini kullanır (kişisel portfolyomdaki tasarımla aynı): yavaşça kayan gümüş ışık zemini üzerinde yarı saydam, bulanık cam yüzeyler ve kenar ışığı, yüzen kapsül menü, cilalı gümüş butonlar, fırçalanmış gümüş vurgu yazıları; Space Grotesk ve JetBrains Mono fontları. Tüm stiller `assets/css/style.css` içindedir; mobilde performans için kartlar koyu cama döner ve "hareketi azalt" ayarında animasyonlar kapanır.

## Özellikler

**Ziyaretçi**
- Kategori, fiyat aralığı ve kelime aramasıyla filtreleme; fiyata, isme, puana veya tarihe göre sıralama
- Detay sayfasında teknik özellik tablosu, ortalama puan ve benzer ürünler
- 1-5 yıldız puanlı yorum (yönetici onayından sonra yayınlanır)
- Favoriler: `localStorage` içinde `ss_favorites` anahtarıyla saklanır
- Son filtre: `localStorage` içinde `ss_last_filter` anahtarıyla saklanır; ana sayfaya filtresiz dönüldüğünde "Uygula / Unut" seçeneği gösterilir

**Yönetici**
- Oturum açma (şifre `password_hash` ile `data/users.json` içinde saklanır, `password_verify` ile doğrulanır; 5 hatalı denemeden sonra 60 sn bekleme). Tüm panel sayfaları ve veri değiştiren işlemler sunucuda oturum kontrolü yapar; çıkıştan sonra panele erişilemez
- Ürün ekleme, düzenleme, silme; özellikler `Özellik: Değer` satırlarıyla girilir
- Görsel için URL ya da dosya yükleme (JPG/PNG/WEBP/GIF, en fazla 2 MB). Görsel yoksa kategori ikonu gösterilir
- Yorumları onaylama, yayından kaldırma, silme

**Güvenlik**
- Tüm çıktılar `htmlspecialchars` ile kaçışlanır (XSS)
- Tüm POST formlarında CSRF token
- JSON dosyalarına kilitli (`flock`) ve önce geçici dosyaya yazılarak kaydedilir
- Bozuk veya okunamayan JSON dosyası mevcut verinin üzerine yazılmasına yol açmaz
- Yorum formunda bot tuzağı ve 30 saniyelik gönderim sınırı
- Yüklenen dosyaların türü içeriğinden (`finfo`) kontrol edilir, rastgele isimle kaydedilir

## Doğrulama ve mesajlar

- Ürün formu (PHP tarafında): ad 2-120 karakter, geçerli kategori, fiyat 0'dan büyük sayı, kısa açıklama en fazla 200 karakter, görsel türü ve boyutu. Hatalar ilgili alanın altında gösterilir.
- Yorum formu: isim 2-50 karakter, puan 1-5, yorum 5-1000 karakter.
- Başarılı işlemlerden sonra bilgi mesajı gösterilir ("Ürün eklendi.", "Ürün güncellendi." vb.).
- Liste boşsa "Henüz ürün eklenmedi.", filtreye uyan kayıt yoksa "Uygun ürün bulunamadı." yazar.
- Kaydı bulunamayan düzenleme / silme işlemlerinde veri değiştirilmez ve hata mesajı gösterilir.

## Veri formatı

`products.json`:
```json
{
  "id": 13,
  "name": "Galaxy S26 Ultra",
  "category": "telefon",
  "price": 132999,
  "short_description": "...",
  "description": "...",
  "image": "uploads/galaxy-s26-ultra.png",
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

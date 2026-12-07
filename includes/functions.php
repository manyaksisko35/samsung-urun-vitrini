<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// ---------- Oturum ----------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// ---------- Yardımcılar ----------
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function format_price(float $price): string
{
    return number_format($price, 2, ',', '.') . ' ₺';
}

function format_date(string $iso): string
{
    $ts = strtotime($iso);
    return $ts ? date('d.m.Y H:i', $ts) : '';
}

function category_name(string $key): string
{
    return CATEGORIES[$key] ?? $key;
}

function flash(?string $message = null, string $type = 'success'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---------- JSON dosya işlemleri ----------
/** Veri dosyası okunamadığında veya bozuk olduğunda fırlatılır. */
class DataFileException extends RuntimeException
{
}

/**
 * Dosya hiç yoksa boş liste döner (ilk kurulum).
 * Dosya okunamıyor veya JSON bozuksa hata fırlatır: böylece hiçbir kayıt
 * işlemi mevcut veriyi boş listeyle ezemez.
 */
function read_json(string $file): array
{
    if (!file_exists($file)) {
        return [];
    }
    $fp = @fopen($file, 'r');
    if (!$fp) {
        throw new DataFileException(basename($file) . ' dosyası okunamadı.');
    }
    flock($fp, LOCK_SH);
    $raw = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    if ($raw === false) {
        throw new DataFileException(basename($file) . ' dosyası okunamadı.');
    }
    if (trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new DataFileException(basename($file) . ' dosyasındaki JSON bozuk: ' . json_last_error_msg());
    }
    return $data;
}

// Veri dosyası hatasında anlaşılır bir sayfa göster; hiçbir veri değiştirilmez.
set_exception_handler(function (Throwable $ex): void {
    http_response_code(500);
    $msg = $ex instanceof DataFileException
        ? $ex->getMessage() . ' Veriler korunması için hiçbir değişiklik kaydedilmedi. Dosyayı düzeltip sayfayı yenileyin.'
        : 'Beklenmeyen bir hata oluştu.';
    error_log((string)$ex);
    echo '<!doctype html><html lang="tr"><meta charset="utf-8"><title>Hata</title>'
        . '<body style="font-family:sans-serif;background:#030303;color:#eee;padding:40px">'
        . '<h1>Veri hatası</h1><p>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p></body></html>';
});

function write_json(string $file, array $data): bool
{
    $json = json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    // Önce geçici dosyaya yaz, sonra taşı: yarım yazılmış dosya oluşmaz.
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, $file);
}

/**
 * Yeni kayıt kimliği verir. Verilen en büyük kimlik data/ids.json içinde
 * saklanır; böylece silinen bir kaydın kimliği başka kayda verilmez.
 * $type: 'products' veya 'comments'
 */
function next_id(string $type, array $items): int
{
    $max = 0;
    foreach ($items as $item) {
        $max = max($max, (int)($item['id'] ?? 0));
    }
    $counters = file_exists(IDS_FILE) ? json_decode((string)file_get_contents(IDS_FILE), true) : [];
    if (!is_array($counters)) {
        throw new DataFileException('ids.json dosyasındaki JSON bozuk.');
    }
    $id = max($max, (int)($counters[$type] ?? 0)) + 1;
    $counters[$type] = $id;
    $json = json_encode($counters, JSON_PRETTY_PRINT);
    if (file_put_contents(IDS_FILE, $json, LOCK_EX) === false) {
        throw new DataFileException('ids.json dosyasına yazılamadı.');
    }
    return $id;
}

// ---------- Kullanıcılar ----------
/** data/users.json içinden kullanıcı adına göre kayıt (parola hash'li). */
function find_user(string $username): ?array
{
    foreach (read_json(USERS_FILE) as $u) {
        if (isset($u['username'], $u['password_hash']) && hash_equals((string)$u['username'], $username)) {
            return $u;
        }
    }
    return null;
}

// ---------- Ürünler ----------
function get_products(): array
{
    return read_json(PRODUCTS_FILE);
}

function save_products(array $products): bool
{
    return write_json(PRODUCTS_FILE, $products);
}

function find_product(int $id): ?array
{
    foreach (get_products() as $p) {
        if ((int)$p['id'] === $id) {
            return $p;
        }
    }
    return null;
}

function product_image_url(array $p, string $base = ''): string
{
    $img = trim((string)($p['image'] ?? ''));
    if ($img === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $img)) {
        return $img;
    }
    return $base . ltrim($img, '/');
}

/** "Anahtar: Değer" satırlarını diziye çevirir. */
function parse_specs(string $text): array
{
    $specs = [];
    foreach (preg_split('/\R/', $text) as $line) {
        $line = trim($line);
        if ($line === '' || !str_contains($line, ':')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode(':', $line, 2));
        if ($k !== '' && $v !== '') {
            $specs[$k] = $v;
        }
    }
    return $specs;
}

function specs_to_text(array $specs): string
{
    $lines = [];
    foreach ($specs as $k => $v) {
        $lines[] = $k . ': ' . $v;
    }
    return implode("\n", $lines);
}

function lower(string $s): string
{
    return mb_strtolower(strtr($s, ['I' => 'ı', 'İ' => 'i']), 'UTF-8');
}

/** Listeleme sayfasındaki filtreleri uygular. */
function filter_products(array $products, array $f): array
{
    $q    = lower(trim((string)($f['q'] ?? '')));
    $cat  = (string)($f['category'] ?? '');
    $min  = ($f['min'] ?? '') !== '' ? (float)$f['min'] : null;
    $max  = ($f['max'] ?? '') !== '' ? (float)$f['max'] : null;
    $sort = (string)($f['sort'] ?? 'newest');

    $result = array_filter($products, function (array $p) use ($q, $cat, $min, $max) {
        if ($cat !== '' && $p['category'] !== $cat) {
            return false;
        }
        if ($min !== null && (float)$p['price'] < $min) {
            return false;
        }
        if ($max !== null && (float)$p['price'] > $max) {
            return false;
        }
        if ($q !== '') {
            $haystack = lower(implode(' ', [
                $p['name'],
                $p['short_description'] ?? '',
                $p['description'] ?? '',
                category_name($p['category']),
                implode(' ', $p['specs'] ?? []),
            ]));
            foreach (preg_split('/\s+/', $q) as $word) {
                if (!str_contains($haystack, $word)) {
                    return false;
                }
            }
        }
        return true;
    });

    $ratings = rating_summary();
    usort($result, function (array $a, array $b) use ($sort, $ratings) {
        return match ($sort) {
            'price_asc'  => $a['price'] <=> $b['price'],
            'price_desc' => $b['price'] <=> $a['price'],
            'name'       => strcoll($a['name'], $b['name']),
            'rating'     => ($ratings[$b['id']]['avg'] ?? 0) <=> ($ratings[$a['id']]['avg'] ?? 0),
            default      => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''),
        };
    });

    return $result;
}

// ---------- Yorumlar ----------
function get_comments(): array
{
    return read_json(COMMENTS_FILE);
}

function save_comments(array $comments): bool
{
    return write_json(COMMENTS_FILE, $comments);
}

function approved_comments_for(int $productId): array
{
    $list = array_filter(
        get_comments(),
        fn($c) => (int)$c['product_id'] === $productId && $c['status'] === 'approved'
    );
    usort($list, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
    return $list;
}

/** Ürün id => ['avg' => float, 'count' => int] (yalnızca onaylı yorumlar). */
function rating_summary(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $sum = [];
    foreach (get_comments() as $c) {
        if ($c['status'] !== 'approved') {
            continue;
        }
        $id = (int)$c['product_id'];
        $sum[$id]['total'] = ($sum[$id]['total'] ?? 0) + (int)$c['rating'];
        $sum[$id]['count'] = ($sum[$id]['count'] ?? 0) + 1;
    }
    $cache = [];
    foreach ($sum as $id => $s) {
        $cache[$id] = ['avg' => $s['total'] / $s['count'], 'count' => $s['count']];
    }
    return $cache;
}

function stars(float $rating): string
{
    $full = (int)round($rating);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}

// ---------- Güvenlik ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = (string)($_POST['csrf'] ?? '');
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Geçersiz form isteği. Sayfayı yenileyip tekrar deneyin.');
    }
}

function is_admin(): bool
{
    return !empty($_SESSION['admin']);
}

function require_admin(): void
{
    if (!is_admin()) {
        redirect('login.php');
    }
}

// ---------- Görsel ----------
/** Ürün görseli yoksa kategoriye göre basit bir SVG ikon döndürür. */
function category_icon(string $category): string
{
    $paths = [
        'telefon'  => '<rect x="22" y="6" width="36" height="68" rx="7"/><line x1="34" y1="66" x2="46" y2="66"/>',
        'tablet'   => '<rect x="10" y="10" width="60" height="60" rx="6"/><circle cx="40" cy="63" r="2"/>',
        'saat'     => '<rect x="26" y="4" width="28" height="14" rx="3"/><rect x="26" y="62" width="28" height="14" rx="3"/><circle cx="40" cy="40" r="22"/><polyline points="40,28 40,40 48,46"/>',
        'kulaklik' => '<path d="M16 48v-8a24 24 0 0 1 48 0v8"/><rect x="10" y="46" width="12" height="20" rx="4"/><rect x="58" y="46" width="12" height="20" rx="4"/>',
    ];
    $inner = $paths[$category] ?? '<rect x="14" y="14" width="52" height="52" rx="8"/>';
    return '<svg viewBox="0 0 80 80" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}

/** Kategoriye göre ortam ışığı rengi (S26 Ultra temasındaki amb-* sınıfları). */
function ambient_for(string $category): string
{
    return [
        'telefon'  => 'cyan',
        'tablet'   => 'teal',
        'saat'     => 'sunset',
        'kulaklik' => 'violet',
    ][$category] ?? 'silver';
}

function product_visual(array $p, string $base = ''): string
{
    $url = product_image_url($p, $base);
    if ($url !== '') {
        return '<img src="' . e($url) . '" alt="' . e($p['name']) . '" loading="lazy">';
    }
    return '<div class="placeholder cat-' . e($p['category']) . '">' . category_icon($p['category']) . '</div>';
}

/** Ürün kartı (listeleme ve benzer ürünler için). */
function render_card(array $p, string $base = ''): string
{
    $r = rating_summary()[$p['id']] ?? null;
    $ratingHtml = $r
        ? '<span class="stars" title="' . number_format($r['avg'], 1) . '">' . stars($r['avg']) . '</span> <small>(' . $r['count'] . ')</small>'
        : '<small class="muted">Henüz yorum yok</small>';

    return '
    <article class="card sg-card">
        <button class="fav-btn" type="button" data-fav="' . (int)$p['id'] . '" aria-label="Favorilere ekle" title="Favorilere ekle">♥</button>
        <a href="' . $base . 'product.php?id=' . (int)$p['id'] . '" class="card-link">
            <div class="card-img cat-' . e($p['category']) . '">' . product_visual($p, $base) . '</div>
            <div class="card-body">
                <span class="badge">' . e(category_name($p['category'])) . '</span>
                <h3>' . e($p['name']) . '</h3>
                <p class="muted">' . e($p['short_description'] ?? '') . '</p>
                <div class="rating">' . $ratingHtml . '</div>
                <div class="price">' . format_price((float)$p['price']) . '</div>
            </div>
        </a>
    </article>';
}

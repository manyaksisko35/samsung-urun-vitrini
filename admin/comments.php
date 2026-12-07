<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// İşlemler: onayla, yayından kaldır, sil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $comments = get_comments();
    $back = 'comments.php?status=' . urlencode((string)($_GET['status'] ?? 'pending'));

    // Kayıt yoksa veya işlem tanınmıyorsa hiçbir şeyi değiştirme.
    $exists = (bool)array_filter($comments, fn($c) => (int)$c['id'] === $id);
    if (!$exists) {
        flash('Yorum bulunamadı; hiçbir değişiklik yapılmadı.', 'error');
        redirect($back);
    }
    if (!in_array($action, ['delete', 'approve', 'unpublish'], true)) {
        flash('Geçersiz işlem.', 'error');
        redirect($back);
    }

    if ($action === 'delete') {
        $comments = array_filter($comments, fn($c) => (int)$c['id'] !== $id);
        $msg = 'Yorum silindi.';
    } else {
        $status = $action === 'approve' ? 'approved' : 'pending';
        foreach ($comments as &$c) {
            if ((int)$c['id'] === $id) {
                $c['status'] = $status;
            }
        }
        unset($c);
        $msg = $status === 'approved' ? 'Yorum onaylandı.' : 'Yorum yayından kaldırıldı.';
    }
    if (save_comments($comments)) {
        flash($msg);
    } else {
        flash('Değişiklik kaydedilemedi. data/ klasörünün yazma iznini kontrol edin.', 'error');
    }
    redirect($back);
}

$statusFilter = in_array($_GET['status'] ?? '', ['pending', 'approved', 'all'], true) ? $_GET['status'] : 'pending';

$productNames = array_column(get_products(), 'name', 'id');
$comments = get_comments();
if ($statusFilter !== 'all') {
    $comments = array_filter($comments, fn($c) => $c['status'] === $statusFilter);
}
usort($comments, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));

$base = '../';
$activeNav = 'admin';
$pageTitle = 'Yorum denetimi';
$adminPage = 'comments';
require __DIR__ . '/../includes/header.php';
?>

<div class="admin-wrap">
    <h1 class="title title-page">Yorum denetimi</h1>
    <?php require __DIR__ . '/_nav.php'; ?>

    <p class="actions">
        <?php foreach (['pending' => 'Onay bekleyen', 'approved' => 'Yayında', 'all' => 'Tümü'] as $key => $label): ?>
            <a href="?status=<?= $key ?>" class="btn btn-small <?= $statusFilter === $key ? '' : 'btn-ghost' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </p>

    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Ürün</th><th>Yazan</th><th>Puan</th><th>Yorum</th><th>Tarih</th><th>Durum</th><th>İşlemler</th></tr>
            </thead>
            <tbody>
            <?php if (!$comments): ?>
                <tr><td colspan="7" class="muted">Gösterilecek yorum yok.</td></tr>
            <?php endif; ?>
            <?php foreach ($comments as $c): ?>
                <tr>
                    <td><a href="../product.php?id=<?= (int)$c['product_id'] ?>" target="_blank"><?= e($productNames[$c['product_id']] ?? '(silinmiş ürün)') ?></a></td>
                    <td><?= e($c['name']) ?></td>
                    <td><span class="stars"><?= stars((float)$c['rating']) ?></span></td>
                    <td style="max-width:360px;overflow-wrap:anywhere"><?= nl2br(e($c['text'])) ?></td>
                    <td><small><?= e(format_date($c['created_at'])) ?></small></td>
                    <td><span class="status status-<?= e($c['status']) ?>"><?= $c['status'] === 'approved' ? 'Yayında' : 'Bekliyor' ?></span></td>
                    <td>
                        <div class="actions">
                            <form method="post" action="?status=<?= e($statusFilter) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <?php if ($c['status'] === 'approved'): ?>
                                    <button name="action" value="unpublish" class="btn btn-small btn-ghost">Kaldır</button>
                                <?php else: ?>
                                    <button name="action" value="approve" class="btn btn-small">Onayla</button>
                                <?php endif; ?>
                            </form>
                            <form method="post" action="?status=<?= e($statusFilter) ?>" data-confirm="Yorum kalıcı olarak silinsin mi?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <button name="action" value="delete" class="btn btn-small btn-danger">Sil</button>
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

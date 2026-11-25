<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

if (is_admin()) {
    redirect('index.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    // Basit kaba kuvvet koruması: 5 hatalı denemeden sonra 60 sn bekle.
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'until' => 0];
    if ($attempts['until'] > time()) {
        $error = 'Çok fazla hatalı deneme. ' . ($attempts['until'] - time()) . ' saniye sonra tekrar deneyin.';
    } elseif (hash_equals(ADMIN_USER, $username) && password_verify($password, ADMIN_PASS_HASH)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        unset($_SESSION['login_attempts']);
        flash('Hoş geldiniz!');
        redirect('index.php');
    } else {
        $attempts['count']++;
        if ($attempts['count'] >= 5) {
            $attempts = ['count' => 0, 'until' => time() + 60];
        }
        $_SESSION['login_attempts'] = $attempts;
        $error = 'Kullanıcı adı veya şifre hatalı.';
    }
}

$base = '../';
$pageTitle = 'Yönetici girişi';
require __DIR__ . '/../includes/header.php';
?>

<div class="login-box admin-form">
    <h1 class="title title-page">Yönetici girişi</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label for="username">Kullanıcı adı</label>
        <input id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
        <label for="password">Şifre</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit" class="btn btn-block">Giriş yap</button>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

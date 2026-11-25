</main>
<footer class="site-footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?> — Bu site bir eğitim projesidir, Samsung ile resmi bir bağlantısı yoktur.</p>
        <?php if (!is_admin()): ?>
            <p><a href="<?= $base ?>admin/login.php">Yönetici girişi</a></p>
        <?php endif; ?>
    </div>
</footer>
<script src="<?= $base ?>assets/js/app.js"></script>
</body>
</html>

</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <span class="footer-logo">SAMSUNG</span>
        <span class="footer-note">
            Eğitim amaçlı konsept proje. Samsung ile resmi bir bağlantısı yoktur. Fiyatlar örnektir.
            <?php if (!is_admin()): ?>
                <br><a href="<?= $base ?>admin/login.php">Yönetici girişi</a>
            <?php endif; ?>
        </span>
    </div>
</footer>
<script src="<?= $base ?>assets/js/app.js"></script>
</body>
</html>

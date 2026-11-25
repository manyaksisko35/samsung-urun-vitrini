<?php /** Panel üst menüsü. $adminPage: 'products' | 'comments' | 'form' */ ?>
<nav class="admin-nav">
    <a href="index.php" class="btn <?= ($adminPage ?? '') === 'products' ? '' : 'btn-ghost' ?>">Ürünler</a>
    <a href="product_form.php" class="btn <?= ($adminPage ?? '') === 'form' ? '' : 'btn-ghost' ?>">+ Yeni ürün</a>
    <a href="comments.php" class="btn <?= ($adminPage ?? '') === 'comments' ? '' : 'btn-ghost' ?>">Yorumlar<?php
        $pendingCount = count(array_filter(get_comments(), fn($c) => $c['status'] === 'pending'));
        echo $pendingCount ? ' (' . $pendingCount . ' bekliyor)' : '';
    ?></a>
    <a href="../index.php" class="btn btn-ghost" target="_blank">Siteyi gör ↗</a>
    <form method="post" action="logout.php" style="margin-left:auto">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-ghost">Çıkış</button>
    </form>
</nav>

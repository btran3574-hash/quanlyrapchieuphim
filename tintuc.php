<?php
require __DIR__ . '/app.php';

// Lấy những bài đã đăng từ database.
$articles = query(
    "SELECT * FROM tintuc
     WHERE TrangThai = 'DaDang'
     ORDER BY MaTinTuc DESC"
)->fetchAll();

publicHead('Tin tức');
?>

<h1>Tin tức từ rạp</h1>

<?php foreach ($articles as $article): ?>
    <section class="card">
        <h2><?= h($article['TieuDe']) ?></h2>

        <p class="muted">
            Ngày tạo: <?= h($article['NgayTao']) ?>
        </p>

        <p><?= nl2br(h($article['NoiDung'])) ?></p>
    </section>
<?php endforeach; ?>

<?php if (!$articles): ?>
    <section class="card">
        Chưa có tin tức được đăng.
    </section>
<?php endif; ?>

<?php publicFoot(); ?>
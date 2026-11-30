
<div class="movie-reviews">
  <?php showError($error); ?>
  <?php if ($movie): ?>
  <section class="card review-heading"><?php if ($movie['AnhPoster']): ?><img src="<?= h($movie['AnhPoster']) ?>" alt="Poster <?= h($movie['TenPhim']) ?>"><?php endif; ?><div><p class="eyebrow">Đánh giá từ người mua vé</p><h1><?= h($movie['TenPhim']) ?></h1><p class="review-average"><?= $stats['SoLuot'] ? '★ '.number_format((float)$stats['DiemTB'],1,',','.').' / 5' : 'Chưa có đánh giá' ?></p><p class="dashboard-note"><?= (int)$stats['SoLuot'] ?> lượt đánh giá</p><a class="btn btn-ghost btn-sm" href="<?= h($movieHomeUrl) ?>#phim-<?= $movieId ?>">Xem phim và lịch chiếu</a></div></section>
  <section class="card" id="myReview"><h2><?= $own ? 'Đánh giá của bạn' : 'Chia sẻ trải nghiệm của bạn' ?></h2>
  <?php if ($eligible): $selected = $_SERVER['REQUEST_METHOD'] === 'POST' ? input('Diem') : (string)($own['Diem'] ?? ''); $comment = $_SERVER['REQUEST_METHOD'] === 'POST' ? input('NoiDung') : ($own['NoiDung'] ?? ''); ?>
    <p class="dashboard-note">Bạn đã thanh toán vé thành công và có thể đánh giá ngay. Mỗi tài khoản có một đánh giá cho mỗi phim; bạn có thể sửa lại.</p>
    <form method="post"><?php csrf(); ?><input type="hidden" name="action" value="save"><fieldset class="review-stars"><legend>Chấm điểm phim</legend><?php for ($i=1;$i<=5;$i++): ?><label><input type="radio" name="Diem" value="<?= $i ?>" required <?= $selected === (string)$i ? 'checked' : '' ?>><span><?= $i ?> ★</span></label><?php endfor; ?></fieldset><div class="form-group"><label for="reviewComment">Nhận xét (không bắt buộc)</label><textarea id="reviewComment" name="NoiDung" maxlength="1000" rows="4" placeholder="Bạn thích điều gì ở bộ phim?"><?= h($comment) ?></textarea></div><button class="btn btn-accent"><?= $own ? 'Cập nhật đánh giá' : 'Gửi đánh giá' ?></button></form>
  <?php elseif (!$user): ?><p class="dashboard-note">Đăng nhập để đánh giá ngay sau khi mua vé và thanh toán thành công.</p><a class="btn btn-accent" href="dangnhap.php">Đăng nhập</a>
  <?php else: ?><p class="dashboard-note">Bạn có thể đánh giá ngay khi có vé thuộc tài khoản đã thanh toán thành công. Không cần chờ suất chiếu kết thúc.</p><a class="btn btn-ghost" href="vecuatoi.php">Vé của tôi</a><?php endif; ?>
  </section>
  <section class="card"><h2>Nhận xét của người xem</h2><?php if (!$reviews): ?><p class="dashboard-note">Chưa có nhận xét. Điểm sao sẽ được tính từ đánh giá thật của người mua vé.</p><?php endif; ?>
    <?php foreach ($reviews as $review): ?><article class="review-item"><div><strong><?= h($review['TenDangNhap']) ?></strong><span class="review-score"><?= str_repeat('★',(int)$review['Diem']) ?> · <?= (int)$review['Diem'] ?>/5</span></div><p class="review-verified">Đã mua vé · <?= h(date('d/m/Y H:i',strtotime($review['NgayCapNhat']))) ?></p><?php if ($review['NoiDung']): ?><p class="review-comment"><?= h($review['NoiDung']) ?></p><?php endif; ?></article><?php endforeach; ?>
    <?php if ($pages>1): ?><nav class="my-ticket-pagination" aria-label="Phân trang đánh giá"><?php if ($page>1): ?><a class="btn btn-ghost" href="?phim=<?= $movieId ?>&amp;page=<?= $page-1 ?>">Trang trước</a><?php endif; ?><span>Trang <?= $page ?> / <?= $pages ?></span><?php if ($page<$pages): ?><a class="btn btn-ghost" href="?phim=<?= $movieId ?>&amp;page=<?= $page+1 ?>">Trang sau</a><?php endif; ?></nav><?php endif; ?>
  </section>
  <?php else: ?><a class="btn btn-ghost" href="index.php">Về trang chủ</a><?php endif; ?>
</div>
<?php publicFoot(); ?>

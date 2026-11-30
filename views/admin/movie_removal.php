<div class="admin-content">
  <div class="page-header"><div><h1>Gỡ phim</h1><p class="dashboard-note">Xử lý phim và dữ liệu liên quan trong một lần.</p></div><a class="btn btn-ghost" href="phim.php">Quay lại danh sách phim</a></div>
  <?php showError($error); ?>
  <?php if ($plan && $purgePlan): $movie=$plan['movie']; ?>
  <section class="card">
    <h2><?= h($movie['TenPhim']) ?></h2>
    <p class="dashboard-note">Trạng thái: <?= h(label($movie['TrangThai'])) ?></p>
    <div class="seats-summary"><span><strong><?= count($purgePlan['shows']) ?></strong> suất chiếu</span><span><strong><?= count($purgePlan['tickets']) ?></strong> vé</span><span><strong><?= count($purgePlan['payments']) ?></strong> thanh toán</span><span><strong><?= count($purgePlan['orders']) ?></strong> đơn hàng</span><span><strong><?= count($purgePlan['items']) ?></strong> dòng bỏng nước</span><span><strong><?= count($purgePlan['reviews']) ?></strong> đánh giá</span></div>
    <?php if ($purgePlan['shows']): ?>
    <details class="dashboard-details"><summary>Xem suất chiếu liên quan</summary><div class="table-wrap"><table class="data-table"><thead><tr><th>Suất</th><th>Phòng</th><th>Bắt đầu</th><th>Trạng thái</th></tr></thead><tbody>
    <?php foreach ($purgePlan['shows'] as $show): ?><tr><td>#<?= (int)$show['MaSuatChieu'] ?></td><td><?= h($show['TenPhong']) ?></td><td><?= h($show['ThoiGianBatDau']) ?></td><td><?= h(label($show['TrangThai'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></details>
    <?php endif; ?>
  </section>

  <section class="card" id="purgeMovie">
    <h2>Xóa toàn bộ dữ liệu phim</h2>
    <div class="movie-removal-warning" role="alert">
      <strong>Xóa vĩnh viễn phim và toàn bộ dữ liệu đi kèm</strong>
      <p>Gồm tất cả suất chiếu, vé (kể cả đã thanh toán/đã sử dụng), thanh toán, đơn hàng, món đã mua, đánh giá và liên kết thể loại của phim này. Bạn không cần xóa từng mục trước.</p>
      <p>Tổng tiền thanh toán thành công bị loại khỏi thống kê: <strong><?= money(decimalAmount($purgePlan['paid_cents'])) ?></strong>. Đây là xóa dữ liệu, không phải hoàn tiền.</p>
    </div>
    <p class="commerce-help">Hệ thống tạo bản sao lưu trước khi xóa và ghi nhật ký. Tham chiếu đến phim trong mục nổi bật/banner cũng được dọn. Phòng, ghế, tài khoản, thể loại, mã giảm giá và sản phẩm dùng chung được giữ lại. File ảnh được giữ để có thể khôi phục từ bản sao lưu.</p>
    <form method="post">
      <?php csrf(); ?>
      <input type="hidden" name="id" value="<?= (int)$movie['MaPhim'] ?>">
      <input type="hidden" name="action" value="purge">
      <input type="hidden" name="purge_token" value="<?= h($_SESSION['movie_purge_pending']['token']??'') ?>">
      <div class="form-group"><label for="purgeMovieName">Nhập đúng tên phim để xác nhận: <?= h($movie['TenPhim']) ?></label><input id="purgeMovieName" name="confirm_name" autocomplete="off" placeholder="<?= h($movie['TenPhim']) ?>" required></div>
      <div class="form-actions"><button class="btn btn-danger">Xóa toàn bộ dữ liệu phim</button><a class="btn btn-ghost" href="phim.php">Giữ lại phim</a></div>
    </form>
  </section>

  <?php if ($plan['tickets']): ?>
  <section class="card">
    <h2>Ngừng chiếu và giữ lịch sử</h2>
    <?php if ($plan['blockers']): ?>
      <p class="dashboard-note">Phim còn vé ở <?= count($plan['blockers']) ?> suất chưa kết thúc nên chưa thể dùng cách ngừng chiếu này. Để dọn dữ liệu thử ngay, dùng mục Xóa toàn bộ dữ liệu phim ở trên.</p>
    <?php else: ?>
      <p class="commerce-help">Ẩn phim khỏi trang khách hàng và đóng bán các suất còn lại. Lịch sử vé, thanh toán và doanh thu vẫn được giữ nguyên.</p>
      <form method="post"><?php csrf(); ?><input type="hidden" name="id" value="<?= (int)$movie['MaPhim'] ?>"><input type="hidden" name="action" value="confirm"><input type="hidden" name="mode" value="archive"><input type="hidden" name="snapshot" value="<?= h($plan['snapshot']) ?>"><button class="btn btn-ghost">Xác nhận ngừng chiếu, giữ lịch sử</button></form>
    <?php endif; ?>
  </section>
  <?php endif; ?>
  <?php endif; ?>
</div>
<?php adminPageFoot(); ?>

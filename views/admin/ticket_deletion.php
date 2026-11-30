<div class="admin-content">
<div class="page-header"><h1>Xác nhận xóa vé</h1><a href="ve.php" class="btn btn-ghost">Quay lại danh sách</a></div>
<?php showError($error); ?>
<?php if ($plan): ?>
<section class="card">
  <h2>Bạn đang chuẩn bị xóa <?= count($plan['tickets']) ?> vé</h2>
  <p class="commerce-help">Đây là xóa vĩnh viễn dữ liệu, không phải hủy vé hoặc hoàn tiền. Hệ thống tạo bản sao lưu trước khi xóa. Doanh thu, lượt dùng mã giảm giá và ghế trống sẽ được tính lại theo dữ liệu còn lại.</p>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>Mã vé</th><th>Phim</th><th>Suất chiếu</th><th>Phòng / Ghế</th><th>Trạng thái</th></tr></thead><tbody>
  <?php foreach ($plan['tickets'] as $ticket): ?><tr><td>#<?= (int)$ticket['MaVe'] ?></td><td><?= h($ticket['TenPhim']) ?></td><td><?= h($ticket['ThoiGianBatDau']) ?></td><td><?= h($ticket['TenPhong'].' / '.$ticket['HangGhe'].$ticket['SoGhe']) ?></td><td><?= h(label($ticket['TrangThai'])) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <div class="commerce-help" style="margin-top:18px">
    <p>Dữ liệu đi kèm bị xóa: <strong><?= count($plan['payments']) ?> thanh toán</strong>, <strong><?= count($plan['orders']) ?> đơn hàng</strong> và <strong><?= count($plan['items']) ?> dòng bỏng nước</strong>.</p>
    <p>Tổng tiền thanh toán thành công bị loại khỏi thống kê: <strong><?= money(decimalAmount($plan['paid_cents'])) ?></strong>.</p>
    <?php if ($plan['reviews']): ?><p>Có <?= count($plan['reviews']) ?> đánh giá sẽ bị xóa vì tài khoản không còn vé thanh toán hợp lệ cho phim tương ứng.</p><?php endif; ?>
    <p>Thông tin phim, suất chiếu, phòng, ghế và tài khoản được giữ lại.</p>
  </div>
  <form method="post" action="xoave.php"><?php csrf(); ?>
    <input type="hidden" name="action" value="confirm">
    <input type="hidden" name="delete_token" value="<?= h($_SESSION['ticket_delete_pending']['token']??'') ?>">
    <div class="form-group"><label for="deleteConfirmation">Nhập XOA VE để xác nhận</label><input id="deleteConfirmation" name="confirmation" placeholder="XOA VE" pattern="XOA VE" autocomplete="off" required></div>
    <div class="form-actions"><button class="btn btn-danger">Xóa vĩnh viễn <?= count($plan['tickets']) ?> vé</button><a href="ve.php" class="btn btn-ghost">Hủy</a></div>
  </form>
</section>
<?php endif; ?>
</div><?php adminPageFoot(); ?>

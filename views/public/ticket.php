
<section class="card">
  <span class="eyebrow">Rạp Việt · Vé xem phim</span>
  <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:16px;margin-top:12px">
    <h1 style="margin:0">#<?= h($ticket['MaVe']) ?> — <?= h($ticket['TenPhim']) ?></h1>
    <span class="badge <?= $statusClass ?>" style="font-size:13px;padding:5px 14px"><?= h(label($ticket['TrangThai'])) ?></span>
  </div>

  <div class="grid grid-2" style="margin-top:18px">
    <div>
      <p><strong>Phòng:</strong> <?= h($ticket['TenPhong']) ?></p>
      <p><strong>Ghế:</strong> <?= h($ticket['HangGhe'].$ticket['SoGhe']) ?></p>
      <p><strong>Bắt đầu:</strong> <?= h($ticket['ThoiGianBatDau']) ?></p>
      <p><strong>Kết thúc:</strong> <?= h($ticket['ThoiGianKetThuc']) ?></p>
    </div>
    <div>
      <p><strong>Người mua:</strong> <?= h($ticket['KhachHang'] ?: ($ticket['TenNguoiMua'] ?: 'Khách mua tại quầy')) ?></p>
      <p><strong>Loại khách:</strong> <?= $ticket['MaKhachHang'] ? 'Khách có tài khoản' : 'Khách mua tại quầy' ?></p>
      <?php if ($ticket['SoDienThoaiNguoiMua']): ?><p><strong>Số điện thoại:</strong> <?= h($ticket['SoDienThoaiNguoiMua']) ?></p><?php endif; ?>
      <p><strong>Nhân viên bán:</strong> <?= h($ticket['NhanVien']?:'Tự đặt') ?></p>
      <p><strong>Giá vé:</strong> <span style="font-weight:700;font-size:18px;color:var(--accent)"><?= money($ticket['GiaVe']) ?></span></p>
      <?php if($payment): ?><p><strong>Thanh toán:</strong> <?= h(label($payment['TrangThai'])) ?> · <?= h(label($payment['PhuongThuc'])) ?> · <?= h($payment['ThoiGianThanhToan']) ?></p><?php endif; ?>
    </div>
  </div>
  <p class="muted" style="margin-top:14px;font-size:12px">Hệ thống học tập, mọi giao dịch đều mô phỏng.</p>
  <?php if ($ticketCredential): ?>
    <div style="margin-top:20px">
      <h2>Mã QR vào rạp</h2>
      <div id="ticketQr" data-code="<?= h($ticketCredential) ?>" style="background:white;padding:20px;width:232px;box-sizing:border-box" aria-label="Mã QR vé #<?= (int)$ticket['MaVe'] ?>"></div>
      <p>Xuất trình QR hoặc mã vé <strong>#<?= (int)$ticket['MaVe'] ?></strong> cho nhân viên tại cửa phòng chiếu.</p>
      <?php if ($ticket['TrangThai']==='DaSuDung'): ?><p>Vé đã được sử dụng<?= $ticket['SoatVeLuc'] ? ' lúc '.h($ticket['SoatVeLuc']) : '' ?>.</p><?php endif; ?>
    </div>
    <script src="<?= h(assetUrl('assets/vendor/qrcode/qrcode.min.js')) ?>"></script>
    <script src="<?= h(assetUrl('assets/js/ticket_qr.js')) ?>"></script>
  <?php endif; ?>
  <div class="no-print" style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">
    <button class="btn btn-ghost" onclick="window.print()">🖨️ In vé</button>
    <a href="<?= h($ticketListUrl) ?>" class="btn btn-ghost"><?= $ticketListUrl === 'vecuatoi.php' ? 'Vé của tôi' : 'Danh sách vé' ?></a>
    <?php if ($canReview): ?><a class="btn btn-accent" href="danhgia.php?phim=<?= (int)$ticket['MaPhim'] ?>#myReview">Đánh giá phim</a><?php endif; ?>
  </div>
</section>

<?php require APP_ROOT . '/views/public/order.php'; ?>
<?php if($ticket['TrangThai']==='ChoThanhToan'): ?>
<section class="card no-print" id="ticketPayment">
  <h2 style="margin:0 0 14px">Thanh toán mô phỏng</h2>
  <p id="reservationCountdown" class="booking-seat-summary" role="status" data-expires="<?= strtotime(reservationDeadline($ticket)) * 1000 ?>" data-now="<?= time()*1000 ?>">Ghế được giữ tối đa <?= (int)appConfig('reservation_minutes') ?> phút. Vui lòng thanh toán trước khi hết hạn.</p>
  <form method="post"><?php csrf(); ?><input type="hidden" name="action" value="pay">
  <div class="grid grid-2">
    <?php
    $methods=['ChuyenKhoan'=>'Chuyển khoản mô phỏng'];if(isStaff())$methods=['TienMat'=>'Tiền mặt (mô phỏng)']+$methods;
    selectField('PhuongThuc','Phương thức',$methods,array_key_first($methods));
    selectField('KetQua','Kết quả',['ThanhCong'=>'Thành công','ThatBai'=>'Thất bại'],'ThanhCong');
    ?>
  </div>
  <button class="btn btn-accent" style="margin-top:10px">Xác nhận thanh toán <?= money($order['TongTien']) ?></button>
  </form>
  <form method="post" onsubmit="return confirm('Hủy đặt chỗ?');" style="margin-top:12px"><?php csrf(); ?>
    <input type="hidden" name="action" value="cancel">
    <button class="btn btn-danger">Hủy vé chưa thanh toán</button>
  </form>
</section>
<?php endif; ?>
<?php if(isStaff() && $ticket['TrangThai']=='DaThanhToan'): ?>
<section class="card no-print">
  <h2 style="margin:0 0 14px">Soát vé tại rạp</h2>
  <p class="muted">Thực hiện từ 30 phút trước giờ bắt đầu đến khi suất chiếu kết thúc.</p>
  <form method="post"><?php csrf(); ?><input type="hidden" name="action" value="checkin">
    <button class="btn btn-accent" style="margin-top:10px">Xác nhận khách đã vào rạp</button>
  </form>
</section>
<?php endif; ?>
<?php if (input('in',$_GET)==='1' && $ticket['TrangThai'] !== 'ChoThanhToan'): ?><script>window.addEventListener('load', () => window.print());</script><?php endif; ?>
<script src="<?= h(assetUrl('assets/js/reservation_timer.js')) ?>"></script>
<?php publicFoot(); ?>

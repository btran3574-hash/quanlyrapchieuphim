<?php showError($error); ?>
<?php if ($success): ?><div class="card" role="status"><?= h($success) ?></div><?php endif; ?>
<section class="card">
  <h2>Quét QR hoặc nhập mã vé</h2>
  <p class="muted">Kiểm vé từ 30 phút trước giờ chiếu đến khi suất chiếu kết thúc. Mỗi vé chỉ được sử dụng một lần.</p>
  <form method="post" id="checkinLookup"><?php csrf(); ?>
    <div class="form-group"><label for="ticketCode">Mã vé</label><input id="ticketCode" name="code" value="<?= h($code) ?>" placeholder="#123 hoặc RV-…" maxlength="35" autocomplete="off" required></div>
    <button class="btn btn-accent" name="action" value="lookup">Tra cứu vé</button>
    <button class="btn btn-ghost" type="button" id="startScanner">Mở camera quét QR</button>
    <button class="btn btn-ghost" type="button" id="stopScanner" hidden>Dừng camera</button>
  </form>
  <p id="scannerStatus" role="status" class="muted">Có thể dùng máy quét QR USB để nhập mã trực tiếp vào ô trên.</p>
  <video id="scannerVideo" playsinline muted hidden style="width:100%;max-width:480px;border-radius:12px"></video>
</section>
<?php if ($ticket): ?>
<section class="card">
  <h2>#<?= (int)$ticket['MaVe'] ?> · <?= h($ticket['TenPhim']) ?></h2>
  <p><strong>Trạng thái:</strong> <?= h(label($ticket['TrangThai'])) ?></p>
  <p><strong>Phòng / Ghế:</strong> <?= h($ticket['TenPhong'].' / '.$ticket['HangGhe'].$ticket['SoGhe']) ?></p>
  <p><strong>Suất chiếu:</strong> <?= h($ticket['ThoiGianBatDau']) ?> → <?= h($ticket['ThoiGianKetThuc']) ?></p>
  <?php if ($ticket['TrangThai']==='DaSuDung'): ?>
    <p role="status">Vé đã sử dụng. Không cho phép vào rạp lần nữa.</p>
    <?php if ($ticket['SoatVeLuc']): ?><p>Đã soát lúc <?= h($ticket['SoatVeLuc']) ?> bởi <?= h($ticket['NguoiSoat'] ?: 'Nhân viên') ?>.</p><?php endif; ?>
  <?php elseif ($ticket['TrangThai']==='DaThanhToan'): ?>
    <form method="post"><?php csrf(); ?><input type="hidden" name="code" value="<?= h($code) ?>"><button class="btn btn-accent" name="action" value="checkin">Xác nhận khách vào rạp</button></form>
  <?php else: ?><p>Vé chưa thanh toán thành công, chưa được vào rạp.</p><?php endif; ?>
  <a href="chitietve.php?id=<?= (int)$ticket['MaVe'] ?>" class="btn btn-ghost" style="margin-top:12px">Chi tiết vé</a>
</section>
<?php endif; ?>
<script src="<?= h(assetUrl('assets/js/checkin.js')) ?>"></script>
<?php adminPageFoot(); ?>

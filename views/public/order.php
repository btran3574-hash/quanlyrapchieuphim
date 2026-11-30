<section class="card" id="orderSummary">
  <h2>Đơn hàng #<?= (int)$ticket['MaVe'] ?></h2>
  <div class="order-lines">
    <p><span>Vé xem phim</span><strong><?= money($ticket['GiaVe']) ?></strong></p>
    <?php foreach ($orderLines as $line): ?><p><span><?= h($line['TenSanPham']) ?> × <?= (int)$line['SoLuong'] ?></span><strong><?= money($line['DonGia']*$line['SoLuong']) ?></strong></p><?php endforeach; ?>
    <?php if ($order['MaDaApDung']): ?><p><span>Mã <?= h($order['MaDaApDung']) ?></span><strong>−<?= money($order['TienGiam']) ?></strong></p><?php endif; ?>
    <p class="order-total"><span>Tổng thanh toán</span><strong><?= money($order['TongTien']) ?></strong></p>
  </div>
  <?php if ($orderLines): ?>
    <p><strong>Mã nhận bỏng nước: #<?= (int)$ticket['MaVe'] ?></strong> — xuất trình vé tại quầy.</p>
    <p><?= $order['GiaoDoLuc'] ? 'Đã nhận lúc '.h($order['GiaoDoLuc']) : 'Chưa nhận bỏng nước. Chỉ nhận sau khi thanh toán thành công.' ?></p>
    <?php if (isStaff() && !$order['GiaoDoLuc'] && in_array($ticket['TrangThai'],['DaThanhToan','DaSuDung'],true)): ?>
      <form method="post" class="no-print" onsubmit="return confirm('Xác nhận đã giao đủ bỏng nước cho khách?')"><?php csrf(); ?><button class="btn btn-accent" name="action" value="deliver">Xác nhận giao bỏng nước</button></form>
    <?php endif; ?>
  <?php endif; ?>
</section>
<?php if ($ticket['TrangThai']==='ChoThanhToan'): ?>
<section class="card no-print" id="orderEditor">
  <h2>Thêm bỏng nước và ưu đãi</h2>
  <p class="muted">Chọn món rồi bấm “Cập nhật đơn hàng”. Giá được giữ trong thời gian giữ ghế. Bỏng nước không bắt buộc.</p>
  <form method="post" id="orderSelection"><?php csrf(); ?><input type="hidden" name="action" value="order">
    <div class="concession-grid">
      <?php foreach ($products as $product): ?>
      <article class="concession-item">
        <?php if ($product['HinhAnh']): ?><img src="<?= h($product['HinhAnh']) ?>" alt="<?= h($product['TenSanPham']) ?>" loading="lazy"><?php else: ?><div class="concession-placeholder" aria-hidden="true"><?= $product['Loai']==='Nuoc'?'🥤':($product['Loai']==='Combo'?'🍿🥤':'🍿') ?></div><?php endif; ?>
        <h3><?= h($product['TenSanPham']) ?></h3><p><?= h($product['MoTa']) ?></p><strong><?= money($product['Gia']) ?></strong>
        <label for="qty-<?= (int)$product['MaSanPham'] ?>">Số lượng</label><input id="qty-<?= (int)$product['MaSanPham'] ?>" name="SoLuong[<?= (int)$product['MaSanPham'] ?>]" type="number" min="0" max="10" value="<?= (int)($selectedQuantities[$product['MaSanPham']]??0) ?>">
      </article>
      <?php endforeach; ?>
    </div>
    <?php if (!$products): ?><p>Hiện chưa có bỏng nước đang bán. Bạn vẫn có thể tiếp tục thanh toán vé.</p><?php if (currentUser()['VaiTro']==='QuanTriVien'): ?><a class="btn btn-ghost" href="sanpham.php">Thêm sản phẩm trong quản trị</a><?php endif; ?><?php endif; ?>
    <?php foreach ($orderLines as $line): if (!in_array($line['MaSanPham'],array_column($products,'MaSanPham'))): ?><p class="muted"><?= h($line['TenSanPham']) ?> đã ngừng bán, sẽ được bỏ khi cập nhật đơn.</p><?php endif; endforeach; ?>
    <div class="form-group" style="margin-top:20px"><label for="couponCode">Mã giảm giá (không bắt buộc)</label><input id="couponCode" name="MaGiamGia" maxlength="30" value="<?= h($order['MaDaApDung']??'') ?>" placeholder="Nhập mã giảm giá"><small>Để trống mã và cập nhật để bỏ ưu đãi. Mỗi đơn dùng một mã; lượt dùng được tính khi thanh toán thành công.</small></div>
    <button class="btn btn-accent">Cập nhật đơn hàng</button>
    <p id="orderDirty" role="status" hidden>Bạn đã thay đổi lựa chọn. Hãy cập nhật đơn hàng để tính lại tổng tiền trước khi thanh toán.</p>
  </form>
</section>
<script src="<?= h(assetUrl('assets/js/order.js')) ?>"></script>
<?php endif; ?>

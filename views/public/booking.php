

<div class="booking-layout">
  <div class="booking-main">
    <!-- Movie Detail Card -->
    <div class="movie-detail-card">
      <?php if (!empty($show['AnhPoster'])): ?>
        <img class="poster" src="<?= h($show['AnhPoster']) ?>" alt="<?= h($show['TenPhim']) ?>" onerror="this.style.display='none'">
      <?php endif; ?>
      <div class="info">
        <h1><?= h($show['TenPhim']) ?></h1>
        <div class="meta-row"><span><strong>Thể loại:</strong> <?= h($show['TheLoai']?:'Chưa phân loại') ?></span></div>
        <div class="meta-row"><span><strong>Thời lượng:</strong> <?= h($show['ThoiLuong']) ?> phút</span></div>
        <div class="meta-row"><span><strong>Phòng:</strong> <?= h($show['TenPhong']) ?></span></div>
        <div class="meta-row"><span><strong>Giá vé:</strong> <span style="color:var(--accent);font-weight:700;font-size:16px"><?= money($show['GiaVe']) ?></span></span></div>
        <?php if (!empty($show['MoTa'])): ?>
          <p style="color:var(--text-3);font-size:13px;margin-top:10px;line-height:1.7"><?= h($show['MoTa']) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Seat Map -->
    <div class="seat-map">
      <div class="screen">MÀN HÌNH</div>
      <div class="legend">
        <span class="legend-item"><span class="legend-dot"></span>Trống</span>
        <span class="legend-item"><span class="legend-dot vip"></span>VIP</span>
        <span class="legend-item"><span class="legend-dot selected"></span>Đang chọn</span>
        <span class="legend-item"><span class="legend-dot booked"></span>Đã đặt</span>
      </div>
      <div class="seat-rows">
        <?php foreach($rows as $rowLetter=>$seatsInRow): ?>
          <div class="seat-row">
            <span class="seat-row-label"><?= h($rowLetter) ?></span>
            <?php foreach($seatsInRow as $seat):
              $disabled=!$open || $seat['MaVe'] || $seat['TrangThai']!=='SuDung';
              $vipClass = $seat['LoaiGhe']==='VIP' ? 'vip' : '';
            ?>
            <label for="booking-seat-<?= (int)$seat['MaGhe'] ?>" class="seat <?= $vipClass ?> <?= $disabled?'booked':'' ?>">
              <input id="booking-seat-<?= (int)$seat['MaGhe'] ?>" type="radio" name="MaGhe" form="bookingForm" data-seat-name="<?= h($seat['HangGhe'].$seat['SoGhe']) ?>" value="<?= h($seat['MaGhe']) ?>" required <?= $disabled?'disabled':'' ?> <?= !$disabled && input('MaGhe')===(string)$seat['MaGhe'] ? 'checked' : '' ?>>
              <span><?= h($seat['HangGhe'].$seat['SoGhe']) ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if(!$seats): ?><p class="muted" style="text-align:center;margin-top:16px">Phòng chưa có ghế.</p><?php endif; ?>
      <?php if(!$open): ?><div class="card" style="padding:14px;border-left:3px solid var(--bad);background:var(--bad-soft);margin-top:16px;color:var(--bad)">Suất chiếu hiện không nhận đặt vé.</div><?php endif; ?>
    </div>
  </div>

  <!-- Booking Form Sidebar -->
  <div class="booking-sidebar">
    <div class="booking-form">
      <h2>Đặt vé</h2>
      <?php showError($error); ?>
      <p id="bookingSeatSummary" class="booking-seat-summary" role="status" aria-live="polite">Chưa chọn ghế. Bấm vào một ghế còn trống trên sơ đồ.</p>
      <form method="post" id="bookingForm"><?php csrf(); ?>
        <div class="form-group">
          <label>Phim</label>
          <input value="<?= h($show['TenPhim']) ?>" disabled style="background:var(--bg);color:var(--text-3)">
        </div>
        <div class="form-group">
          <label>Phòng chiếu</label>
          <input value="<?= h($show['TenPhong']) ?> · <?= h(date('d/m/Y H:i', strtotime($show['ThoiGianBatDau']))) ?>" disabled style="background:var(--bg);color:var(--text-3)">
        </div>
        <?php if(isStaff()): ?>
          <fieldset class="booking-buyer"><legend>Bán vé cho ai?</legend>
            <label class="booking-buyer-option"><input type="radio" name="LoaiKhachHang" value="self" required <?= $buyerType === 'self' ? 'checked' : '' ?>> Tự đặt cho tôi</label>
            <label class="booking-buyer-option"><input type="radio" name="LoaiKhachHang" value="account" required <?= $buyerType === 'account' ? 'checked' : '' ?>> Khách có tài khoản</label>
            <label class="booking-buyer-option"><input type="radio" name="LoaiKhachHang" value="counter" required <?= $buyerType === 'counter' ? 'checked' : '' ?>> Khách mua tại quầy</label>
          </fieldset>
          <div id="selfBuyer" class="booking-customer-self" <?= $buyerType !== 'self' ? 'hidden' : '' ?>><strong>Người đặt vé</strong><p><?= h($user['TenDangNhap']) ?></p><p><?= h($user['Email']) ?></p><a href="vecuatoi.php">Vé được lưu trong “Vé của tôi” của bạn.</a></div>
          <div id="accountBuyer" class="form-group" <?= $buyerType !== 'account' ? 'hidden' : '' ?>>
            <label for="customerSearch">Tìm tài khoản khách</label><input id="customerSearch" type="search" maxlength="100" placeholder="Nhập ít nhất 2 ký tự tên hoặc email" autocomplete="off" value="<?= h($selectedCustomer ? $selectedCustomer['TenDangNhap'].' · '.$selectedCustomer['Email'] : '') ?>">
            <input id="customerId" type="hidden" name="MaKhachHang" value="<?= h($selectedCustomer['MaTaiKhoan'] ?? '') ?>">
            <p id="customerSearchStatus" class="booking-buyer-note" role="status"><?= $selectedCustomer ? 'Đã chọn tài khoản khách hàng.' : 'Tìm rồi bấm vào tài khoản trong kết quả.' ?></p><ul id="customerResults" class="customer-results" aria-label="Kết quả tìm khách hàng" hidden></ul>
            <p class="booking-buyer-note">Vé sẽ xuất hiện trong “Vé của tôi” của tài khoản được chọn.</p>
          </div>
          <div id="counterBuyer" <?= $buyerType !== 'counter' ? 'hidden' : '' ?>>
            <div class="form-group"><label for="buyerName">Tên người mua (không bắt buộc)</label><input id="buyerName" name="TenNguoiMua" maxlength="100" value="<?= h(input('TenNguoiMua')) ?>" autocomplete="name"></div>
            <div class="form-group"><label for="buyerPhone">Số điện thoại (không bắt buộc)</label><input id="buyerPhone" type="tel" name="SoDienThoaiNguoiMua" maxlength="30" value="<?= h(input('SoDienThoaiNguoiMua')) ?>" autocomplete="tel"></div>
            <p class="booking-buyer-note">Không cần tài khoản. Có thể tra cứu vé bằng tên, số điện thoại hoặc mã vé tại quầy.</p>
          </div>
        <?php else: ?>
          <div class="booking-customer-self"><strong>Người đặt vé</strong><p><?= h($user['TenDangNhap']) ?></p><p><?= h($user['Email']) ?></p><a href="vecuatoi.php">Vé của bạn được lưu trong “Vé của tôi”</a></div>
        <?php endif; ?>
        <button type="submit" class="btn-book" <?= !$open || !$seats?'disabled':'' ?>>
          🎫 GIỮ GHẾ · <?= money($show['GiaVe']) ?>
        </button>
      </form>
      <p class="muted" style="margin-top:12px">Bước tiếp theo: chọn bỏng nước, nhập mã giảm giá và thanh toán.</p>
    </div>
  </div>
</div>

<script src="<?= h(assetUrl('assets/js/datve.js')) ?>"></script>
<?php publicFoot(); ?>

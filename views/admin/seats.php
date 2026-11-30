
<div class="admin-content">
  <div class="page-header"><div><h1>Sơ đồ ghế theo phòng</h1><p class="dashboard-note">Chọn phòng, tạo ghế hàng loạt và bấm vào ghế để chỉnh sửa.</p></div><a class="btn btn-ghost" href="phong.php">Quản lý phòng</a></div>
  <?php showError($error); ?>
  <?php if (isset($_SESSION['seats_message'])): ?><div class="card appearance-success" role="status"><?= h($_SESSION['seats_message']) ?></div><?php unset($_SESSION['seats_message']); endif; ?>
  <?php if (!$rooms): ?><div class="card"><h2>Chưa có phòng chiếu</h2><p class="dashboard-note">Tạo phòng trước khi thiết lập sơ đồ ghế.</p><a class="btn btn-accent" href="phong.php">+ Tạo phòng chiếu</a></div><?php else: ?>
  <form method="get" class="card seats-room-picker"><div class="form-group"><label for="roomPicker">Phòng chiếu</label><select name="phong" id="roomPicker" required><option value="">Chọn phòng</option><?php foreach ($rooms as $room): ?><option value="<?= (int)$room['MaPhong'] ?>" <?= $roomId === (int)$room['MaPhong'] ? 'selected' : '' ?>><?= h($room['TenPhong']) ?> · <?= (int)$room['SoGhe'] ?> ghế · <?= h(label($room['TrangThai'])) ?></option><?php endforeach; ?></select></div><button class="btn btn-accent">Xem sơ đồ</button></form>
  <?php if ($roomId && isset($roomMap[$roomId])): ?>
  <div class="seats-summary"><span><strong><?= count($seats) ?></strong> tổng ghế</span><span><strong><?= count($seats)-$vip ?></strong> thường</span><span><strong><?= $vip ?></strong> VIP</span><span><strong><?= $maintenance ?></strong> bảo trì</span><span><strong><?= count($seats)-$maintenance ?></strong> đang sử dụng</span></div>
  <div class="seats-admin-layout">
    <section class="seat-map admin-seat-map"><h2><?= h($roomMap[$roomId]['TenPhong']) ?></h2>
      <div class="seat-selection-tools" id="seatSelectionTools" hidden><label class="appearance-check"><input id="multiSeatMode" type="checkbox" <?= $batchMode ? 'checked' : '' ?>> Chỉnh sửa nhiều ghế</label><button class="btn btn-ghost btn-sm" type="button" id="selectAllSeats" hidden>Chọn tất cả</button><button class="btn btn-ghost btn-sm" type="button" id="clearSeatSelection" hidden>Bỏ chọn</button></div>
      <p class="dashboard-note" id="seatSelectionHint" role="status">Bấm vào một ghế trên sơ đồ để mở bảng chỉnh sửa.</p><div class="screen">MÀN HÌNH</div>
      <div class="admin-seat-scroll"><div class="admin-seat-rows">
      <?php foreach ($rows as $letter=>$rowSeats): ?><div class="seat-row"><span class="seat-row-label" data-row-label><?= h($letter) ?></span><button type="button" class="seat-row-toggle" data-select-row="<?= h($letter) ?>" aria-label="Chọn cả hàng <?= h($letter) ?>" hidden><?= h($letter) ?></button><?php foreach ($rowSeats as $seat): $name=$seat['HangGhe'].$seat['SoGhe']; ?>
        <a class="seat admin-seat <?= $seat['LoaiGhe']==='VIP' ? 'vip' : '' ?> <?= $seat['TrangThai']==='BaoTri' ? 'maintenance' : '' ?> <?= ($editing['MaGhe'] ?? null)==$seat['MaGhe'] ? 'selected' : '' ?>" data-seat-id="<?= (int)$seat['MaGhe'] ?>" data-seat-name="<?= h($name) ?>" data-seat-row="<?= h($letter) ?>" href="ghe.php?phong=<?= $roomId ?>&amp;sua=<?= (int)$seat['MaGhe'] ?>#seatEditor" aria-label="<?= h('Sửa ghế '.$name.', '.label($seat['LoaiGhe']).', '.label($seat['TrangThai'])) ?>" title="<?= h($name.' · '.label($seat['LoaiGhe']).' · '.label($seat['TrangThai'])) ?>" <?= ($editing['MaGhe'] ?? null)==$seat['MaGhe'] ? 'aria-current="true"' : '' ?>><?= h($name) ?></a>
      <?php endforeach; ?></div><?php endforeach; ?>
      </div></div>
      <?php if (!$seats): ?><p class="dashboard-note seats-empty">Phòng chưa có ghế. Dùng “Tạo ghế hàng loạt” để tạo sơ đồ đầu tiên.</p><?php endif; ?>
      <div class="legend"><span class="legend-item"><span class="legend-dot"></span>Thường</span><span class="legend-item"><span class="legend-dot vip"></span>VIP</span><span class="legend-item"><span class="legend-dot maintenance"></span>Bảo trì</span><span class="legend-item"><span class="legend-dot selected"></span>Đang sửa</span></div>
      <p class="dashboard-note">Đây là cấu hình ghế của phòng. Ghế trống/đã đặt được xác định riêng cho từng suất chiếu.</p>
    </section>
    <div>
      <section class="card seats-editor" id="seatEditor" <?= $batchMode ? 'hidden' : '' ?>>
        <?php if ($editing): ?><h2>Chỉnh sửa ghế <?= h($editing['HangGhe'].$editing['SoGhe']) ?></h2>
        <form method="post"><?php csrf(); ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($editing['MaGhe'] ?? 0) ?>"><input type="hidden" name="MaPhong" value="<?= $roomId ?>">
          <div class="grid grid-2"><div class="form-group"><label for="seatRow">Hàng ghế</label><input id="seatRow" name="HangGhe" value="<?= h(input('HangGhe',$formData)) ?>" maxlength="1" pattern="[A-Za-z]" placeholder="A" required></div><div class="form-group"><label for="seatNumber">Số ghế</label><input id="seatNumber" name="SoGhe" type="number" min="1" max="2147483647" value="<?= h(input('SoGhe',$formData)) ?>" required></div></div>
          <?php selectField('LoaiGhe','Loại ghế',['Thuong'=>'Thường','VIP'=>'VIP'],input('LoaiGhe',$formData) ?: 'Thuong'); selectField('TrangThai','Trạng thái',['SuDung'=>'Sử dụng','BaoTri'=>'Bảo trì'],input('TrangThai',$formData) ?: 'SuDung'); ?>
          <div class="form-actions"><button class="btn btn-accent">Lưu thay đổi</button><a class="btn btn-ghost" href="ghe.php?phong=<?= $roomId ?>#seatEditor">Bỏ chọn</a></div>
        </form>
          <form method="post" class="seat-delete-form" onsubmit="return confirm('Xóa ghế này khỏi phòng?');"><?php csrf(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$editing['MaGhe'] ?>"><input type="hidden" name="MaPhong" value="<?= $roomId ?>"><button class="btn btn-danger btn-sm">Xóa ghế</button><p class="dashboard-note">Ghế đã có vé không thể xóa hoặc đổi vị trí. Không chuyển bảo trì khi còn vé cho suất chưa kết thúc.</p></form>
        <?php else: ?><div class="seat-edit-placeholder"><span aria-hidden="true">💺</span><h2>Chọn ghế để chỉnh sửa</h2><p class="dashboard-note">Bấm vào ghế trên sơ đồ để đổi loại, trạng thái hoặc vị trí. Bật “Chỉnh sửa nhiều ghế” để cập nhật nhiều ghế cùng lúc.</p></div><?php endif; ?>
      </section>
      <section class="card seats-editor" id="batchSeatEditor" <?= !$batchMode ? 'hidden' : '' ?>><h2>Chỉnh sửa nhiều ghế</h2>
        <p id="batchSeatCount" class="seats-bulk-preview" role="status">Chọn ghế trên sơ đồ để chỉnh sửa.</p>
        <p id="batchSeatNames" class="dashboard-note"></p>
        <form method="post" id="batchSeatsForm"><?php csrf(); ?><input type="hidden" name="action" value="batch"><input type="hidden" name="MaPhong" value="<?= $roomId ?>"><div id="batchSeatInputs"><?php foreach ($batchSelected as $selected): ?><input type="hidden" name="seats[]" value="<?= $selected ?>"><?php endforeach; ?></div>
          <div class="form-group"><label for="batchType">Loại ghế</label><select id="batchType" name="BatchLoaiGhe"><?php foreach ([''=>'Giữ nguyên','Thuong'=>'Thường','VIP'=>'VIP'] as $value=>$title): ?><option value="<?= h($value) ?>" <?= input('BatchLoaiGhe')===$value ? 'selected' : '' ?>><?= h($title) ?></option><?php endforeach; ?></select></div>
          <div class="form-group"><label for="batchStatus">Trạng thái</label><select id="batchStatus" name="BatchTrangThai"><?php foreach ([''=>'Giữ nguyên','SuDung'=>'Sử dụng','BaoTri'=>'Bảo trì'] as $value=>$title): ?><option value="<?= h($value) ?>" <?= input('BatchTrangThai')===$value ? 'selected' : '' ?>><?= h($title) ?></option><?php endforeach; ?></select></div>
          <p class="dashboard-note">Chỉ thay đổi thuộc tính đã chọn. Nếu có ghế chưa đủ điều kiện bảo trì, toàn bộ lựa chọn sẽ được giữ nguyên.</p><button class="btn btn-accent" id="saveBatchSeats">Lưu thay đổi</button>
        </form>
      </section>
      <section class="card seats-editor"><h2>Tạo ghế hàng loạt</h2><form method="post" id="bulkSeatsForm"><?php csrf(); ?><input type="hidden" name="action" value="bulk"><input type="hidden" name="MaPhong" value="<?= $roomId ?>">
        <div class="grid grid-2"><div class="form-group"><label for="bulkFirst">Từ hàng</label><input id="bulkFirst" name="HangTu" maxlength="1" pattern="[A-Za-z]" value="<?= h(input('HangTu',$bulkData) ?: 'A') ?>" required></div><div class="form-group"><label for="bulkLast">Đến hàng</label><input id="bulkLast" name="HangDen" maxlength="1" pattern="[A-Za-z]" value="<?= h(input('HangDen',$bulkData) ?: 'F') ?>" required></div><div class="form-group"><label for="bulkCount">Số ghế mỗi hàng</label><input id="bulkCount" name="MoiHang" type="number" min="1" max="50" value="<?= h(input('MoiHang',$bulkData) ?: '10') ?>" required></div><div class="form-group"><label for="bulkStart">Số bắt đầu</label><input id="bulkStart" name="SoBatDau" type="number" min="1" max="999" value="<?= h(input('SoBatDau',$bulkData) ?: '1') ?>" required></div></div>
        <?php selectField('LoaiGhe','Loại cho ghế mới',['Thuong'=>'Thường','VIP'=>'VIP'],input('LoaiGhe',$bulkData) ?: 'Thuong'); ?>
        <p class="seats-bulk-preview" id="bulkPreview" role="status">A–F, mỗi hàng 10 ghế: 60 vị trí.</p><p class="dashboard-note">Tạo tối đa 1.000 ghế/lần. Chỉ thêm vị trí còn thiếu; không ghi đè ghế đang có. Ghế mới ở trạng thái Sử dụng.</p><button class="btn btn-accent">Tạo ghế hàng loạt</button>
      </form></section>
    </div>
  </div>
  <?php endif; endif; ?>
</div>
<script src="<?= h(assetUrl('assets/js/ghe.js')) ?>"></script>
<?php adminPageFoot(); ?>

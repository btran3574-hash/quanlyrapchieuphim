
<div class="admin-content">
  <div class="page-header">
    <h1>🎫 Danh sách vé</h1>
    <a href="suatchieu.php" class="btn btn-accent">📋 Chọn suất chiếu</a>
  </div>

  <?php showError($filterError); ?>
  <?php if($showFilter!=='' && $filterError===''): ?><p class="dashboard-note">Đang xem vé của suất #<?= h($showFilter) ?>. <a href="suatchieu.php?sua=<?= h($showFilter) ?>">Xem suất chiếu</a></p><?php endif; ?>
  <div class="card">
    <form method="get" class="form-group" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
      <?php if($showFilter!=='' && $filterError===''): ?><input type="hidden" name="suat" value="<?= h($showFilter) ?>"><?php endif; ?>
      <div style="flex:1;min-width:180px"><label>Tìm phim, mã vé, người mua, email hoặc số điện thoại</label><input type="text" name="q" value="<?= h($q) ?>"></div>
      <button class="btn btn-ghost">🔍 Tìm</button>
      <a href="ve.php" class="btn btn-ghost" style="margin-left:auto">Tất cả</a>
    </form>
    <?php if ($isAdmin): ?>
    <form method="post" action="xoave.php" id="ticketDeleteSelection" class="ticket-selection-tools">
      <?php csrf(); ?><input type="hidden" name="action" value="preview">
      <span id="selectedTicketCount" role="status">Chọn vé cần xóa bằng ô tích bên dưới.</span>
      <button class="btn btn-danger btn-sm" id="deleteSelectedTickets">Xóa vé đã chọn</button>
    </form>
    <?php endif; ?>
    <div class="table-wrap" style="margin-top:14px"><table class="data-table">
      <thead><tr><?php if ($isAdmin): ?><th><input id="selectAllTickets" type="checkbox" aria-label="Chọn tất cả vé trên trang này"></th><?php endif; ?><th>#</th><th>Phim</th><th>Suất chiếu</th><th>Phòng / Ghế</th><th>Khách hàng</th><th>Tổng đơn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach($rows as $row): ?>
        <tr data-record-id="<?= (int)$row['MaVe'] ?>">
          <?php if ($isAdmin): ?><td><input class="ticket-delete-checkbox" type="checkbox" name="ids[]" value="<?= (int)$row['MaVe'] ?>" form="ticketDeleteSelection" aria-label="Chọn vé #<?= (int)$row['MaVe'] ?>"></td><?php endif; ?>
          <td><strong>#<?= h($row['MaVe']) ?></strong></td>
          <td><?= h($row['TenPhim']) ?></td>
          <td><?= h($row['ThoiGianBatDau']) ?></td>
          <td><?= h($row['TenPhong'].' / '.$row['HangGhe'].$row['SoGhe']) ?></td>
          <td><?= h($row['KhachHang']) ?><?php if ($row['SoDienThoaiNguoiMua']): ?><br><small><?= h($row['SoDienThoaiNguoiMua']) ?></small><?php endif; ?><br><small><?= $row['MaKhachHang'] ? 'Có tài khoản' : 'Mua tại quầy' ?></small></td>
          <td><?= money($row['TongDon']??$row['GiaVe']) ?></td>
          <td><span class="badge badge-<?= badgeClass($row['TrangThai']) ?>"><?= h(label($row['TrangThai'])) ?></span></td>
          <td><div class="commerce-actions"><a href="chitietve.php?id=<?= h($row['MaVe']) ?>" class="btn btn-ghost btn-sm" aria-label="Chi tiết vé #<?= (int)$row['MaVe'] ?>">📄</a><?php if ($isAdmin): ?><button class="btn btn-danger btn-sm" type="submit" name="single_id" value="<?= (int)$row['MaVe'] ?>" form="ticketDeleteSelection" aria-label="Xóa vé #<?= (int)$row['MaVe'] ?>">Xóa</button><?php endif; ?></div></td>
        </tr>
      <?php endforeach; ?>
      <?php if(!$rows): ?><tr><td colspan="<?= $isAdmin?9:8 ?>" style="text-align:center;color:var(--text-3)">Chưa có vé phù hợp.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
<?php renderPagination($pager); ?>
  </div>
</div>
<?php if ($isAdmin): ?><script src="<?= h(assetUrl('assets/js/ticket_selection.js')) ?>"></script><?php endif; ?>
<?php adminPageFoot(); ?>

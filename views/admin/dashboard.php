
<div class="admin-content">
  <div class="page-header"><div><h1>Dashboard</h1><p class="dashboard-note">Tổng quan kinh doanh và hoạt động của rạp.</p></div><div class="dashboard-quick"><a class="btn btn-ghost" href="phim.php">+ Thêm phim</a><a class="btn btn-accent" href="suatchieu.php">+ Tạo suất chiếu</a></div></div>
  <section class="card dashboard-filter">
    <div class="dashboard-presets">
      <?php foreach (['Hôm nay'=>date('Y-m-d'), '7 ngày'=>date('Y-m-d', strtotime('-6 days')), 'Tháng này'=>date('Y-m-01')] as $label=>$date): ?>
        <a class="btn <?= $from===$date && $to===date('Y-m-d') ? 'btn-accent' : 'btn-ghost' ?> btn-sm" href="dashboard.php?<?= h(http_build_query(['tu'=>$date,'den'=>date('Y-m-d')])) ?>"><?= h($label) ?></a>
      <?php endforeach; ?>
    </div>
    <form method="get" class="dashboard-dates"><div><label for="from">Từ ngày</label><input id="from" type="date" name="tu" value="<?= h($from) ?>" required></div><div><label for="to">Đến ngày</label><input id="to" type="date" name="den" value="<?= h($to) ?>" required></div><button class="btn btn-accent">Áp dụng</button></form>
  </section>
  <?php showError($error); ?>
  <?php if ($error === ''): ?>
  <p class="dashboard-note">Khoảng thống kê: <?= h(date('d/m/Y', strtotime($from))) ?> – <?= h(date('d/m/Y', strtotime($to))) ?></p>
  <div class="stats-grid">
    <?php foreach ([['green','💰',money($revenue),'Doanh thu đã thanh toán','revenue'],['purple','🎫',$sold,'Vé đã bán','sold'],['blue','🎬',$shows,'Suất chiếu trong kỳ','shows'],['orange','💺',($capacity ? number_format($occupied / $capacity * 100, 1, ',', '.') : '0') . '%',"Lấp đầy · $occupied/$capacity ghế",'occupancy']] as [$color,$icon,$value,$title,$key]): ?>
      <div class="stat-card"><div class="stat-icon <?= $color ?>"><?= $icon ?></div><div><div class="stat-value" data-stat="<?= $key ?>"><?= h($value) ?></div><div class="stat-label"><?= h($title) ?></div></div></div>
    <?php endforeach; ?>
  </div>
  <p class="dashboard-note">Tiền vé: <?= money($ticketGross) ?> · Bỏng nước: <?= money($foodGross) ?> · Giảm giá: −<?= money($discountTotal) ?>. Doanh thu là số tiền thực thu của toàn đơn theo ngày thanh toán thành công. Suất chiếu và lấp đầy tính theo ngày chiếu, loại trừ suất đã hủy.</p>
  <section class="card dashboard-section"><h2>Doanh thu theo ngày</h2>
    <?php if ((float)$revenue === 0): ?><p class="dashboard-note">Chưa có doanh thu trong khoảng ngày này.</p><?php endif; ?>
    <div class="revenue-scroll"><div class="revenue-chart" style="--days:<?= count($daily) ?>" role="list" aria-label="Doanh thu từng ngày">
      <?php foreach ($daily as $date=>$row): ?><div class="revenue-day" role="listitem" tabindex="0" title="<?= h(date('d/m/Y', strtotime($date)) . ': ' . money($row['revenue']) . ' · ' . $row['sold'] . ' vé') ?>"><div class="revenue-track"><div class="revenue-bar" style="height:<?= (float)$row['revenue'] / $maxRevenue * 100 ?>%"></div></div><span><?= h(date('d/m', strtotime($date))) ?></span><div class="revenue-tooltip"><?= h(date('d/m/Y', strtotime($date))) ?><br><?= money($row['revenue']) ?><br><?= (int)$row['sold'] ?> vé</div></div><?php endforeach; ?>
    </div></div>
    <details class="dashboard-details"><summary>Xem bảng số liệu theo ngày</summary><div class="table-wrap"><table class="data-table"><thead><tr><th>Ngày thanh toán</th><th>Vé đã bán</th><th>Doanh thu</th></tr></thead><tbody><?php foreach ($daily as $date=>$row): ?><tr><td><?= h(date('d/m/Y', strtotime($date))) ?></td><td><?= (int)$row['sold'] ?></td><td><?= money($row['revenue']) ?></td></tr><?php endforeach; ?></tbody></table></div></details>
  </section>
  <section class="card dashboard-section"><h2>Top 5 phim bán chạy</h2><p class="dashboard-note">Xếp theo số vé đã thanh toán trong khoảng đã chọn.</p><div class="table-wrap"><table class="data-table"><thead><tr><th>Phim</th><th>Vé đã bán</th><th>Doanh thu</th></tr></thead><tbody>
    <?php foreach ($movies as $movie): ?><tr><td><div class="dashboard-movie"><?php if ($movie['AnhPoster']): ?><img src="<?= h($movie['AnhPoster']) ?>" alt="" loading="lazy"><?php endif; ?><strong><?= h($movie['TenPhim']) ?></strong></div></td><td><?= (int)$movie['SoVe'] ?></td><td><?= money($movie['DoanhThu']) ?></td></tr><?php endforeach; ?>
    <?php if (!$movies): ?><tr><td colspan="3">Chưa có vé đã thanh toán trong khoảng ngày này.</td></tr><?php endif; ?>
  </tbody></table></div></section>
  <div class="grid grid-2 dashboard-operations">
    <section class="card"><h2>Suất chiếu sắp tới</h2><p class="dashboard-note">Tối đa 6 suất trong khoảng đã chọn.</p><div class="table-wrap"><table class="data-table"><thead><tr><th>Phim / Phòng</th><th>Bắt đầu</th><th>Trạng thái</th></tr></thead><tbody>
      <?php foreach ($upcoming as $show): ?><tr><td><?= h($show['TenPhim']) ?><br><small><?= h($show['TenPhong']) ?></small></td><td><?= h(date('d/m/Y H:i', strtotime($show['ThoiGianBatDau']))) ?></td><td><span class="badge badge-<?= badgeClass($show['TrangThai']) ?>"><?= h(label($show['TrangThai'])) ?></span></td></tr><?php endforeach; ?>
      <?php if (!$upcoming): ?><tr><td colspan="3">Không có suất chiếu sắp tới trong khoảng ngày này.</td></tr><?php endif; ?>
    </tbody></table></div><a class="btn btn-ghost btn-sm" href="suatchieu.php">Quản lý suất chiếu</a></section>
    <section class="card"><h2>Vé chờ thanh toán</h2><p class="dashboard-note">Tối đa 6 vé mới nhất, theo ngày đặt trong khoảng đã chọn.</p><div class="table-wrap"><table class="data-table"><thead><tr><th>Vé / Phim</th><th>Ngày đặt</th><th>Giá vé</th></tr></thead><tbody>
      <?php foreach ($pending as $ticket): ?><tr><td><a href="chitietve.php?id=<?= (int)$ticket['MaVe'] ?>">#<?= (int)$ticket['MaVe'] ?></a><br><?= h($ticket['TenPhim']) ?></td><td><?= h(date('d/m/Y H:i', strtotime($ticket['ThoiGianDat']))) ?></td><td><?= money($ticket['GiaVe']) ?></td></tr><?php endforeach; ?>
      <?php if (!$pending): ?><tr><td colspan="3">Không có vé chờ thanh toán trong khoảng ngày này.</td></tr><?php endif; ?>
    </tbody></table></div><a class="btn btn-ghost btn-sm" href="ve.php">Quản lý vé</a></section>
  </div>
  <?php endif; ?>
</div>
<?php adminPageFoot(); ?>

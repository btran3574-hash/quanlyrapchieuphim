
<section class="my-tickets">
  <div class="my-tickets-heading"><div><h1>Vé của tôi</h1><p class="dashboard-note">Xem lại vé cá nhân đã đặt, thanh toán và lịch chiếu của bạn.</p></div><a class="btn btn-accent" href="<?= h($movieBrowseUrl) ?>">Đặt thêm vé</a></div>
  <?php showError($error); ?>
  <nav class="my-ticket-tabs" aria-label="Lọc vé"><?php foreach ($tabs as $key=>$name): ?><a href="vecuatoi.php?tab=<?= $key ?>" class="btn <?= $key === $tab ? 'btn-accent' : 'btn-ghost' ?>" <?= $key === $tab ? 'aria-current="page"' : '' ?>><?= h($name) ?> <span><?= $counts[$key] ?></span></a><?php endforeach; ?></nav>
  <?php if ($tab === 'upcoming'): ?><p class="dashboard-note">Vé đã thanh toán của các suất chưa kết thúc, bao gồm suất đang chiếu.</p><?php elseif ($tab === 'ended'): ?><p class="dashboard-note">Lịch sử vé của suất đã kết thúc hoặc đã hủy.</p><?php endif; ?>
  <?php if (!$tickets): ?><div class="card my-tickets-empty"><span aria-hidden="true">🎟️</span><h2><?= $counts['all'] ? 'Không có vé trong mục này' : 'Bạn chưa đặt vé nào' ?></h2><p class="dashboard-note">Chọn phim và suất chiếu để bắt đầu trải nghiệm tại rạp.</p><a class="btn btn-accent" href="<?= h($movieBrowseUrl) ?>">Khám phá phim</a></div><?php else: ?>
  <div class="my-ticket-grid">
    <?php foreach ($tickets as $ticket):
      $isPending = $ticket['TrangThai'] === 'ChoThanhToan';
      $canPay = $isPending && $ticket['TrangThaiSuat'] === 'MoBan' && $ticket['ThoiGianBatDau'] > date('Y-m-d H:i:s') && $ticket['TrangThaiPhong'] === 'HoatDong' && $ticket['TrangThaiPhim'] !== 'NgungChieu' && $ticket['TrangThaiGhe'] === 'SuDung';
      $ended = $ticket['ThoiGianKetThuc'] <= date('Y-m-d H:i:s');
      $cancelled = $ticket['TrangThaiSuat'] === 'DaHuy';
      $url = 'chitietve.php?id=' . (int)$ticket['MaVe'];
    ?>
    <article class="card my-ticket-card" data-ticket-id="<?= (int)$ticket['MaVe'] ?>">
      <div class="my-ticket-poster"><?php if ($ticket['AnhPoster']): ?><img src="<?= h($ticket['AnhPoster']) ?>" alt="Poster <?= h($ticket['TenPhim']) ?>" loading="lazy"><?php else: ?><span aria-hidden="true">🎬</span><?php endif; ?></div>
      <div class="my-ticket-info"><div class="my-ticket-topline"><span>Vé #<?= (int)$ticket['MaVe'] ?></span><span class="badge badge-<?= badgeClass($ticket['TrangThai']) ?>"><?= h(label($ticket['TrangThai'])) ?></span></div>
        <h2><?= h($ticket['TenPhim']) ?></h2>
        <dl><div><dt>Phòng / Ghế</dt><dd><?= h($ticket['TenPhong'].' / '.$ticket['HangGhe'].$ticket['SoGhe']) ?></dd></div><div><dt>Bắt đầu</dt><dd><?= h(date('d/m/Y H:i', strtotime($ticket['ThoiGianBatDau']))) ?></dd></div><div><dt>Kết thúc</dt><dd><?= h(date('d/m/Y H:i', strtotime($ticket['ThoiGianKetThuc']))) ?></dd></div><div><dt>Tổng đơn</dt><dd><?= money($ticket['TongDon']??$ticket['GiaVe']) ?></dd></div></dl>
        <?php if ($cancelled): ?><p class="my-ticket-notice">Suất chiếu đã hủy. Liên hệ rạp nếu bạn đã thanh toán.</p><?php elseif ($ended): ?><p class="dashboard-note">Suất chiếu đã kết thúc.</p><?php elseif ($isPending && !$canPay): ?><p class="my-ticket-notice">Suất này hiện không nhận thanh toán. Bạn có thể hủy đặt chỗ chưa thanh toán.</p><?php endif; ?>
        <div class="my-ticket-actions"><a class="btn btn-ghost btn-sm" href="<?= h($url) ?>">Xem vé</a>
          <?php if ($canPay): ?><a class="btn btn-accent btn-sm" href="<?= h($url) ?>#ticketPayment">Thanh toán</a><?php endif; ?>
          <?php if (in_array($ticket['TrangThai'], ['DaThanhToan','DaSuDung'], true) && $ticket['ThanhToanThanhCong']): ?><a class="btn btn-accent btn-sm" href="danhgia.php?phim=<?= (int)$ticket['MaPhim'] ?>#myReview"><?= isset($ownReviews[$ticket['MaPhim']]) ? 'Sửa đánh giá' : 'Đánh giá phim' ?></a><?php endif; ?>
          <?php if ($isPending): ?><form method="post" onsubmit="return confirm('Hủy đặt chỗ chưa thanh toán này?');"><?php csrf(); ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int)$ticket['MaVe'] ?>"><button class="btn btn-ghost btn-sm">Hủy đặt chỗ</button></form><?php else: ?><a class="btn btn-ghost btn-sm" href="<?= h($url) ?>&amp;in=1" target="_blank" rel="noopener">In vé</a><?php endif; ?>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php if ($pages > 1): ?><nav class="my-ticket-pagination" aria-label="Phân trang vé"><?php if ($page>1): ?><a class="btn btn-ghost" href="vecuatoi.php?tab=<?= $tab ?>&amp;page=<?= $page-1 ?>">Trang trước</a><?php endif; ?><span>Trang <?= $page ?> / <?= $pages ?></span><?php if ($page<$pages): ?><a class="btn btn-ghost" href="vecuatoi.php?tab=<?= $tab ?>&amp;page=<?= $page+1 ?>">Trang sau</a><?php endif; ?></nav><?php endif; ?>
  <?php endif; ?>
</section>
<?php publicFoot(); ?>

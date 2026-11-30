

<!-- Hero Carousel -->
<?php if ($home['show_hero'] && ($customBanners || $featured)): ?>
<section aria-label="<?= h($home['hero_title']) ?>">
<div class="hero" id="heroCarousel">
  <?php if ($customBanners): ?>
    <?php foreach ($customBanners as $i=>$banner): ?>
      <div class="hero-slide <?= $i === 0 ? 'active' : '' ?>" style="background-image:url('<?= h($banner['image']) ?>')">
        <div class="hero-content"><span class="eyebrow"><?= h($home['hero_title']) ?></span><h1><?= h($banner['title']) ?></h1><p><?= h($banner['description']) ?></p>
          <?php if ($banner['movie'] !== '' && in_array((int)$banner['movie'], array_map('intval', $bannerMovies), true)): ?><a href="index.php?all=1&amp;phim=<?= (int)$banner['movie'] ?><?= appearancePreview() ? '&amp;preview=1' : (($u['VaiTro'] ?? '') === 'QuanTriVien' ? '&amp;view=live' : '') ?>#phim-<?= (int)$banner['movie'] ?>" class="btn btn-accent">Xem phim và lịch chiếu</a><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
  <?php foreach ($featured as $i => $movie):
    $activeClass = $i === 0 ? 'active' : '';
    $posterBg = !empty($movie['AnhPoster']) ? 'background-image:url('.h($movie['AnhPoster']).')' : 'background:var(--bg-3)';
  ?>
  <div class="hero-slide <?= $activeClass ?>" style="<?= $posterBg ?>">
    <div class="hero-content">
      <span class="eyebrow"><?= h($home['hero_title']) ?></span>
      <h1><?= h($movie['TenPhim']) ?></h1>
      <p><?= h($movie['MoTa'] ?? 'Một bộ phim hay đang chiếu tại rạp. Đặt vé ngay để trải nghiệm.') ?></p>
      <div class="hero-meta">
        <a class="rating" href="danhgia.php?phim=<?= (int)$movie['MaPhim'] ?>"><?= $movie['SoDanhGia'] ? '★ '.number_format((float)$movie['DiemTB'],1,',','.').'/5 · '.$movie['SoDanhGia'].' lượt' : 'Chưa có đánh giá' ?></a>
        <span>⏱️ <?= h($movie['ThoiLuong']) ?> phút</span>
        <span>🎭 <?= h($movie['TheLoai'] ?: 'Đang cập nhật') ?></span>
      </div>
      <?php foreach($byMovie[$movie['MaPhim']] ?? [] as $s): ?>
        <a href="datve.php?suat=<?= h($s['MaSuatChieu']) ?>" class="btn btn-accent">🎫 Đặt vé · <?= h(date('d/m H:i', strtotime($s['ThoiGianBatDau']))) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
  <div class="hero-dots" id="heroDots">
    <?php foreach (($customBanners ?: $featured) as $i => $m): ?><span class="<?= $i===0?'active':'' ?>" data-index="<?= $i ?>"></span><?php endforeach; ?>
  </div>
</div>
</section>
<?php endif; ?>

<!-- Filter Bar -->
<div class="filter-bar">
  <label>Lọc theo thể loại:</label>
  <select id="genreFilter" aria-label="Lọc theo thể loại">
    <option value="">Tất cả</option>
    <?php foreach($allGenres as $id=>$name): ?>
      <option value="<?= h($id) ?>" <?= (string)$selectedGenre===(string)$id?'selected':'' ?>><?= h($name) ?></option>
    <?php endforeach; ?>
  </select>
  <div class="search-box">
    <input type="search" id="movieSearch" name="q" aria-label="Tìm tên phim" placeholder="Tìm tên phim..." value="<?= h($q) ?>">
  </div>
</div>

<!-- Movie Grid -->
<h2 id="phim" class="home-section-title"><?= h($home['movies_title']) ?></h2>
<div class="movie-grid">
<?php foreach($movies as $movie): ?>
  <article class="movie-card" id="phim-<?= (int)$movie['MaPhim'] ?>">
    <div class="movie-poster">
      <?php if (!empty($movie['AnhPoster'])): ?>
        <img src="<?= h($movie['AnhPoster']) ?>" alt="<?= h($movie['TenPhim']) ?>" loading="lazy" onerror="this.parentElement.innerHTML='<div class=\'poster-placeholder\'>🎬</div>'">
      <?php else: ?>
        <div class="poster-placeholder">🎬</div>
      <?php endif; ?>
      <a class="rating-badge" href="danhgia.php?phim=<?= (int)$movie['MaPhim'] ?>" title="Xem đánh giá từ người mua vé"><?= $movie['SoDanhGia'] ? '★ '.number_format((float)$movie['DiemTB'],1,',','.').' ('.$movie['SoDanhGia'].')' : '★ Chưa có' ?></a>
      <?php if (!empty($movie['TheLoai'])): ?>
        <span class="genre-badge"><?= h(explode(',', $movie['TheLoai'])[0]) ?></span>
      <?php endif; ?>
    </div>
    <div class="movie-info">
      <h3 title="<?= h($movie['TenPhim']) ?>"><?= h($movie['TenPhim']) ?></h3>
      <p class="movie-meta"><?= h($movie['ThoiLuong']) ?> phút · <?= h($movie['TheLoai'] ?: 'Chưa phân loại') ?></p>
      <a class="movie-review-link" href="danhgia.php?phim=<?= (int)$movie['MaPhim'] ?>">Xem đánh giá (<?= $movie['SoDanhGia'] ?>)</a>
      <div class="movie-actions">
        <?php foreach(($byMovie[$movie['MaPhim']] ?? []) as $s): ?>
          <a href="datve.php?suat=<?= h($s['MaSuatChieu']) ?>" class="btn-sm btn-primary"><?= h(date('d/m H:i', strtotime($s['ThoiGianBatDau']))) ?></a>
        <?php endforeach; ?>
        <?php if (empty($byMovie[$movie['MaPhim']])): ?>
          <span class="muted" style="font-size:11px">Chưa có suất</span>
        <?php endif; ?>
      </div>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php if (!$showAll && $movieTotal > count($movies)): ?>
  <div class="home-show-more"><a class="btn btn-ghost" href="?<?= h(http_build_query(['q'=>$q,'theloai'=>$selectedGenre,'all'=>'1'] + (appearancePreview() ? ['preview'=>'1'] : (input('view',$_GET)==='live' ? ['view'=>'live'] : [])))) ?>#phim">Xem tất cả <?= $movieTotal ?> phim</a></div>
<?php endif; ?>

<?php if ($showAll) renderPagination($moviePager,'index.php'); ?>

<?php if ($home['show_schedule']): ?>
<section class="home-schedule" aria-labelledby="lichchieu"><h2 id="lichchieu" class="home-section-title"><?= h($home['schedule_title']) ?></h2>
  <?php if (!$visibleShows): ?><div class="card"><p class="muted">Chưa có suất chiếu sắp tới phù hợp.</p></div><?php else: ?>
  <div class="home-schedule-grid">
    <?php foreach ($visibleShows as $show): ?><article class="card home-show"><h3><?= h($show['TenPhim']) ?></h3><p><?= h($show['TenPhong']) ?> · <?= h(date('d/m/Y H:i', strtotime($show['ThoiGianBatDau']))) ?></p><div><strong><?= money($show['GiaVe']) ?></strong><a class="btn btn-accent btn-sm" href="datve.php?suat=<?= (int)$show['MaSuatChieu'] ?>">Đặt vé</a></div></article><?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if(!$movies): ?>
  <section class="card" style="text-align:center;padding:40px">
    <p style="font-size:40px;margin-bottom:10px">🎬</p>
    <h3>Chưa có phim phù hợp</h3>
    <p class="muted">Vui lòng quay lại sau hoặc tìm kiếm từ khóa khác.</p>
  </section>
<?php endif; ?>

<?php if(!query("SELECT COUNT(*) FROM taikhoan WHERE VaiTro='QuanTriVien'")->fetchColumn()): ?>
  <section class="card" style="text-align:center;padding:32px">
    <h3>Bắt đầu sử dụng hệ thống</h3>
    <p class="muted" style="margin:8px 0 16px">Chưa có quản trị viên. Khởi tạo tài khoản admin trên máy chủ.</p>
    <a href="khoitao.php" class="btn btn-accent">Khởi tạo quản trị viên</a>
  </section>
<?php endif; ?>

<script src="<?= h(assetUrl('assets/js/home.js')) ?>"></script>

<?php publicFoot(); ?>

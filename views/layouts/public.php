<?php
function publicHead($title) {
    $u = currentUser();
    $identity = appearancePublic('identity');
    $brandName = $identity['name'] ?: footerSettings(appearancePreview())['name'];
    $notice = appearancePublic('notice');
    $homeUrl = 'index.php' . (appearancePreview() ? '?preview=1' : (($u['VaiTro'] ?? '') === 'QuanTriVien' ? '?view=live' : ''));
    ?>
<!doctype html><html lang="vi"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · <?= h($brandName) ?></title>
<?php if ($identity['favicon']): ?><link rel="icon" href="<?= h($identity['favicon']) ?>"><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= h(assetUrl('assets/css/style.css')) ?>">
<style id="appearanceTheme"><?= appearanceThemeCss(appearancePublic('colors')) ?></style>
</head><body class="public-site">
<header class="pub-nav">
  <a href="<?= h($homeUrl) ?>" class="logo">
    <?php if ($identity['logo']): ?><img class="brand-logo" src="<?= h($identity['logo']) ?>" alt=""><?php else: ?><div class="logo-icon">R</div><?php endif; ?>
    <div class="logo-text"><?= h($brandName) ?><small><?= h($identity['slogan']) ?></small></div>
  </a>
  <nav class="nav-links" id="navLinks">
    <a href="tintuc.php">Tin tức</a>
    <a href="<?= h($homeUrl) ?>" class="<?= basename($_SERVER['SCRIPT_NAME'])==='index.php'?'active':'' ?>">Trang chủ</a>
    <a href="<?= h($homeUrl) ?>#phim">Phim</a>
    <?php if (appearancePublic('home')['show_schedule']): ?><a href="<?= h($homeUrl) ?>#lichchieu">Lịch chiếu</a><?php endif; ?>
    <?php if ($u): ?><a href="vecuatoi.php" class="<?= basename($_SERVER['SCRIPT_NAME']) === 'vecuatoi.php' ? 'active' : '' ?>">🎟️ Vé của tôi</a><?php endif; ?>
    <?php if (($u['VaiTro'] ?? '') === 'QuanTriVien'): ?><a href="dashboard.php">Quản trị viên</a><?php endif; ?>
    <?php if (($u['VaiTro'] ?? '') === 'NhanVien'): ?><a href="ve.php">Nghiệp vụ nhân viên</a><?php endif; ?>
  </nav>
  <div class="nav-actions">
    <?php if ($u): ?>
      <div class="nav-user">
        <div class="avatar"><?= h(strtoupper(mb_substr($u['TenDangNhap'] ?? 'U',0,1))) ?></div>
        <span><?= h($u['TenDangNhap']) ?> · <?= h(label($u['VaiTro'])) ?></span>
        <a href="canhan.php">Hồ sơ</a>
        <form method="post" action="dangxuat.php" class="inline" style="display:inline"><?php csrf(); ?>
          <button class="btn-login" style="padding:6px 12px;font-size:12px">Đăng xuất</button>
        </form>
      </div>
    <?php else: ?>
      <a href="dangnhap.php" class="btn-login">Đăng nhập</a>
      <a href="dangky.php" class="btn-register">Đăng ký</a>
    <?php endif; ?>
    <button class="mobile-toggle" onclick="document.getElementById('navLinks').classList.toggle('open')" aria-label="Menu">☰</button>
  </div>
</header>
<main class="main-wrap">
<?php if (appearancePreview()): ?><div class="site-preview-label">Bản xem trước dành cho quản trị viên · nội dung bản nháp</div><?php endif; ?>
<?php if (appearanceNoticeActive($notice)): ?><div class="site-notice site-notice-<?= h($notice['type']) ?>" role="status"><?= h($notice['text']) ?></div><?php endif; ?>
<?php if (isset($_SESSION['flash'])): ?><div class="card" style="padding:14px 18px;border-left:3px solid var(--accent);background:var(--accent-soft);margin-bottom:20px"><?= h($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif;
}

function publicFoot() {
    ?>
</main>
<?php $footerSettings = footerSettings(appearancePreview()); renderSiteFooter($footerSettings); renderFloatingContacts($footerSettings); ?>
</body></html><?php
}


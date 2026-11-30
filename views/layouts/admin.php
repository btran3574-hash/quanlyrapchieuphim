<?php
function adminPageHead($title) {
    $u = currentUser();
    $initial = strtoupper(mb_substr($u['TenDangNhap'] ?? 'A', 0, 1));
    $roleLabel = match($u['VaiTro'] ?? '') { 'QuanTriVien' => 'Quản trị viên', 'NhanVien' => 'Nhân viên', default => 'Khách hàng' };
    ?>
<!doctype html><html lang="vi"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($title) ?> · Rạp Việt Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= h(assetUrl('assets/css/style.css')) ?>">
</head><body>
<div class="admin-layout">
<aside class="admin-sidebar" id="adminSidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">R</div>
    <div class="brand-label">RẠP VIỆT<small><?= $GLOBALS['isAdmin'] ? 'ADMIN' : 'NHÂN VIÊN' ?></small></div>
  </div>
  <nav>
    <?php foreach ($GLOBALS['ADMIN_CFG'] as $group): ?>
      <div class="nav-group"><?= $group['icon'] ?> <?= $group['title'] ?></div>
      <?php foreach ($group['items'] as $pg): if (!isset($GLOBALS['adminPages'][$pg])) continue;
        $isActive = $GLOBALS['currentPage'] === $pg;
        $href = $pg . '.php';
      ?><a href="<?= $href ?>" class="nav-link <?= $isActive ? 'active' : '' ?>">
        <span class="nav-icon"><?= $GLOBALS['adminPages'][$pg]['icon'] ?></span>
        <?= $GLOBALS['adminPages'][$pg]['label'] ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-foot">
    <div class="avatar"><?= $initial ?></div>
    <div class="user-info">
      <div class="user-name"><?= htmlspecialchars($u['TenDangNhap'] ?? 'Admin') ?></div>
      <div class="user-role"><?= $roleLabel ?></div>
    </div>
  </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="document.getElementById('adminSidebar').classList.remove('open');this.classList.remove('open')"></div>
<div class="admin-main">
<header class="admin-topbar">
  <div class="topbar-left">
    <button class="mobile-toggle topbar-burger" onclick="document.getElementById('adminSidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('open')" aria-label="Menu">☰</button>
    <h1><?= htmlspecialchars($title) ?></h1>
  </div>
  <div class="topbar-right">
    <a href="index.php?view=live" class="topbar-link">← Trang công khai</a>
    <a href="vecuatoi.php" class="topbar-link">Vé của tôi</a>
    <a href="canhan.php" class="topbar-link">Hồ sơ</a>
    <form method="post" action="dangxuat.php" class="inline"><?php csrf(); ?>
      <button class="topbar-btn">Đăng xuất</button>
    </form>
  </div>
</header>
<main>
<?php if (isset($_SESSION['flash'])): ?><div class="card" role="status"><?= h($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif; ?>
<?php
}
function adminPageFoot() {
    ?></main></div></div></body></html><?php
}

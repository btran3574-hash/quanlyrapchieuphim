<div class="admin-content commerce-admin">
<div class="page-header"><div><h1>Bỏng nước & combo</h1><p class="muted">Quản lý thực đơn, giá bán và tình trạng phục vụ tại quầy.</p></div><a href="sanpham.php#productForm" class="btn btn-accent">+ Thêm sản phẩm</a></div>
<?php showError($error); ?>
<section class="card">
  <h2><?= !empty($edit['id'])?'Sửa sản phẩm':'Thêm bỏng, nước hoặc combo' ?></h2>
  <form method="post" enctype="multipart/form-data" id="productForm"><?php csrf(); ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= h($edit['id']??'') ?>">
    <div class="grid grid-2">
      <?php field('TenSanPham','Tên sản phẩm',$edit['TenSanPham']??''); selectField('Loai','Loại',['Bong'=>'Bỏng','Nuoc'=>'Nước','Combo'=>'Combo'],$edit['Loai']??'Bong'); ?>
      <div class="form-group"><label for="productPrice">Giá bán (đ)</label><input id="productPrice" type="number" name="Gia" min="1000" max="1000000" step="0.01" value="<?= h($edit['Gia']??'') ?>" required></div>
      <?php selectField('DangBan','Trạng thái',['1'=>'Đang bán','0'=>'Hết hàng / Ngừng bán'],(string)($edit['DangBan']??1)); ?>
      <?php field('MoTa','Mô tả ngắn',$edit['MoTa']??'','text',false); ?>
      <div class="form-group"><label>Ảnh sản phẩm (JPG, PNG, WebP; tối đa 2 MB)</label><input type="file" name="HinhAnh" accept="image/jpeg,image/png,image/webp"><?php if (!empty($edit['HinhAnh'])): ?><img src="<?= h($edit['HinhAnh']) ?>" alt="Ảnh sản phẩm" style="max-height:100px;margin-top:10px"><?php endif; ?></div>
    </div>
    <p class="commerce-help">Combo được bán như một sản phẩm. Bạn có thể xóa món chưa có đơn; món đã có đơn được giữ lại và có thể ngừng bán.</p>
    <div class="form-actions"><button class="btn btn-accent">Lưu sản phẩm</button> <a href="sanpham.php" class="btn btn-ghost"><?= !empty($edit['id'])?'Hủy chỉnh sửa':'Làm mới' ?></a></div>
  </form>
</section>
<section class="card">
  <div class="commerce-list-heading"><div><h2>Danh sách sản phẩm <span class="commerce-count"><?= (int)$pager['total'] ?></span></h2><p class="muted">Bỏng, nước uống và các combo đang quản lý.</p></div></div>
  <form method="get" class="commerce-toolbar"><div class="form-group"><label for="productSearch">Tìm sản phẩm</label><input id="productSearch" name="q" value="<?= h($q) ?>" placeholder="Nhập tên bỏng, nước hoặc combo…"></div><button class="btn btn-ghost">Tìm kiếm</button><?php if ($q!==''): ?><a href="sanpham.php" class="btn btn-ghost">Xóa bộ lọc</a><?php endif; ?></form>
  <div class="table-wrap"><table class="data-table commerce-table"><thead><tr><th>Sản phẩm</th><th>Loại</th><th class="commerce-price">Giá bán</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
    <?php foreach ($products as $p): ?><tr data-product-id="<?= (int)$p['MaSanPham'] ?>">
      <td><div class="commerce-product"><?php if ($p['HinhAnh']): ?><img src="<?= h($p['HinhAnh']) ?>" alt="" loading="lazy"><?php else: ?><span class="commerce-product-icon" aria-hidden="true"><?= $p['Loai']==='Nuoc'?'🥤':($p['Loai']==='Combo'?'🍿🥤':'🍿') ?></span><?php endif; ?><div><strong><?= h($p['TenSanPham']) ?></strong><small><?= h($p['MoTa']?:'Chưa có mô tả') ?></small></div></div></td>
      <td><span class="commerce-category"><?= h(['Bong'=>'Bỏng','Nuoc'=>'Nước','Combo'=>'Combo'][$p['Loai']]??$p['Loai']) ?></span></td>
      <td class="commerce-price"><strong><?= money($p['Gia']) ?></strong></td><td><span class="badge <?= $p['DangBan']?'badge-ok':'badge-info' ?>"><?= $p['DangBan']?'Đang bán':'Ngừng bán' ?></span></td>
      <td><div class="commerce-actions"><a class="btn btn-ghost btn-sm" href="sanpham.php?sua=<?= (int)$p['MaSanPham'] ?>#productForm">Sửa</a>
      <?php if (!$p['SoDon']): ?><form method="post" onsubmit="return confirm('Xóa sản phẩm này khỏi danh mục?')"><?php csrf(); ?><input type="hidden" name="id" value="<?= (int)$p['MaSanPham'] ?>"><button class="btn btn-danger btn-sm" name="action" value="delete">Xóa</button></form>
      <?php elseif ($p['DangBan']): ?><form method="post" onsubmit="return confirm('Ngừng bán sản phẩm này? Các đơn đã mua vẫn được giữ lại.')"><?php csrf(); ?><input type="hidden" name="id" value="<?= (int)$p['MaSanPham'] ?>"><button class="btn btn-ghost btn-sm" name="action" value="archive">Ngừng bán</button></form>
      <?php endif; ?></div><?php if ($p['SoDon']): ?><small class="commerce-history">Đã có đơn · Giữ lịch sử</small><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$products): ?><tr><td colspan="5" class="commerce-empty">Không tìm thấy sản phẩm. Thêm món mới hoặc thử tên khác.</td></tr><?php endif; ?>
  </tbody></table></div><?php renderPagination($pager); ?>
</section>
</div>
<?php adminPageFoot(); ?>

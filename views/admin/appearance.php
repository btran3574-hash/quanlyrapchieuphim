
<div class="admin-content">
  <div class="page-header"><div><h1>Giao diện website</h1><p class="appearance-subtitle">Chuẩn bị bản nháp, xem trước và áp dụng từng mục khi sẵn sàng.</p></div></div>
  <?php renderAppearanceNav($tab); showError($error); ?>
  <?php if (isset($_SESSION['appearance_message'])): ?><div class="card appearance-success" role="status"><?= h($_SESSION['appearance_message']) ?></div><?php unset($_SESSION['appearance_message']); endif; ?>
  <div class="appearance-layout">
    <form method="post" enctype="multipart/form-data" id="appearanceEditor">
      <?php csrf(); ?>
      <section class="card appearance-section">
      <?php if ($tab === 'identity'): ?>
        <h2>Nhận diện rạp</h2>
        <p class="appearance-subtitle">Tên và logo hiển thị ở đầu trang; tên riêng trong chân trang được chỉnh ở tab Chân trang.</p>
        <?php field('brand_name','Tên rạp',$settings['name'] ?: footerSettings()['name']); field('slogan','Slogan / dòng chữ phụ',$settings['slogan'],'text',false); ?>
        <?php foreach (['logo'=>'Logo rạp','favicon'=>'Biểu tượng tab trình duyệt'] as $key=>$label): ?>
          <div class="form-group"><label for="<?= $key ?>"><?= h($label) ?></label><input id="<?= $key ?>" type="file" name="<?= $key ?>" accept="image/jpeg,image/png,image/webp" data-image-preview="preview-<?= $key ?>"><p class="appearance-subtitle">JPG, PNG hoặc WebP, tối đa 2 MB. <?= $key === 'favicon' ? 'Nên dùng PNG vuông, 64 × 64 px.' : 'Nên dùng PNG nền trong suốt.' ?></p><img class="appearance-image" id="preview-<?= $key ?>" src="<?= h($settings[$key]) ?>" alt="<?= h($label) ?>" <?= !$settings[$key] ? 'hidden' : '' ?>><label class="appearance-check"><input type="checkbox" name="remove_<?= $key ?>" value="1"> Bỏ ảnh hiện tại</label></div>
        <?php endforeach; ?>
      <?php elseif ($tab === 'notice'): ?>
        <h2>Thông báo trên website</h2>
        <label class="appearance-check"><input type="checkbox" name="enabled" value="1" <?= $settings['enabled'] ? 'checked' : '' ?>> Bật thông báo</label>
        <div class="form-group"><label for="notice-text">Nội dung (tối đa 500 ký tự)</label><textarea name="text" id="notice-text" maxlength="500" rows="4"><?= h($settings['text']) ?></textarea></div>
        <?php selectField('type','Kiểu thông báo',['info'=>'Thông tin','promo'=>'Ưu đãi','important'=>'Quan trọng'],$settings['type']); ?>
        <?php field('start','Bắt đầu',$settings['start'],'datetime-local',false); field('end','Kết thúc',$settings['end'],'datetime-local',false); ?>
        <p class="appearance-subtitle">Giờ Việt Nam (UTC+7). Để trống ngày bắt đầu để hiển thị ngay; để trống ngày kết thúc để hiển thị liên tục. Bản xem trước cũng tuân theo lịch này.</p>
      <?php elseif ($tab === 'home'): ?>
        <h2>Nội dung trang chủ</h2>
        <p class="appearance-subtitle">Sắp xếp phim nổi bật và điều chỉnh số lượng nội dung trên trang chủ.</p>
        <label class="appearance-check"><input type="checkbox" name="show_hero" value="1" <?= $settings['show_hero'] ? 'checked' : '' ?>> Hiển thị banner đầu trang</label>
        <?php field('hero_title','Nhãn khu vực nổi bật',$settings['hero_title']); field('movies_title','Tiêu đề danh sách phim',$settings['movies_title']); ?>
        <div class="form-group"><label for="movie-limit">Số phim hiển thị ban đầu (1–60)</label><input id="movie-limit" name="movie_limit" type="number" min="1" max="60" value="<?= h($settings['movie_limit']) ?>" required></div>
        <h3 class="appearance-group-title">Phim nổi bật theo thứ tự</h3>
        <p class="appearance-subtitle">Chọn tối đa 5 phim. Để trống toàn bộ để tự lấy 3 phim mới nhất. Danh sách này dùng cho banner tự động; ảnh tùy chỉnh được quản lý tại tab Banner trang chủ.</p>
        <?php for ($i=0; $i<5; $i++): ?>
          <div class="form-group"><label for="featured-<?= $i ?>">Vị trí <?= $i+1 ?></label><select id="featured-<?= $i ?>" name="featured[]"><option value="">Không chọn</option><?php foreach ($movieOptions as $id=>$name): ?><option value="<?= h($id) ?>" <?= (string)($settings['featured'][$i] ?? '') === (string)$id ? 'selected' : '' ?>><?= h($name) ?></option><?php endforeach; ?></select></div>
        <?php endfor; ?>
        <h3 class="appearance-group-title">Lịch chiếu</h3>
        <label class="appearance-check"><input type="checkbox" name="show_schedule" value="1" <?= $settings['show_schedule'] ? 'checked' : '' ?>> Hiển thị khu vực lịch chiếu sắp tới</label>
        <?php field('schedule_title','Tiêu đề lịch chiếu',$settings['schedule_title']); ?>
        <div class="form-group"><label for="schedule-limit">Số suất chiếu hiển thị (1–24)</label><input id="schedule-limit" name="schedule_limit" type="number" min="1" max="24" value="<?= h($settings['schedule_limit']) ?>" required></div>
      <?php elseif ($tab === 'colors'): ?>
        <h2>Màu sắc website</h2>
        <p class="appearance-subtitle">Giữ nền tối của rạp và tùy chỉnh màu nhấn, màu nút trên các trang khách hàng. Màu chữ trên nút tự điều chỉnh để dễ đọc.</p>
        <div class="appearance-palettes">
          <?php foreach (appearanceColorPresets() as $key=>[$name,$accent,$button]): ?><button type="button" class="palette-option" data-palette="<?= $key ?>" data-accent="<?= $accent ?>" data-button="<?= $button ?>" aria-pressed="<?= $settings['preset'] === $key ? 'true' : 'false' ?>"><span class="palette-swatches"><span style="background:<?= $accent ?>"></span><span style="background:<?= $button ?>"></span></span><?= h($name) ?></button><?php endforeach; ?>
        </div>
        <input type="hidden" name="preset" value="<?= h($settings['preset']) ?>">
        <div class="appearance-color-row"><label for="accent-color">Màu chủ đạo</label><input id="accent-color" name="accent" type="color" value="<?= h($settings['accent']) ?>"><output for="accent-color" id="accent-code"><?= h($settings['accent']) ?></output></div>
        <div class="appearance-color-row"><label for="button-color">Màu nút</label><input id="button-color" name="button" type="color" value="<?= h($settings['button']) ?>"><output for="button-color" id="button-code"><?= h($settings['button']) ?></output></div>
        <div id="colorSample" class="appearance-color-sample"><strong>Trải nghiệm điện ảnh tại rạp</strong><p>Màu nhấn cho liên kết và các chi tiết nổi bật.</p><span class="sample-link">Khám phá phim mới</span><span class="sample-button">Đặt vé ngay</span></div>
        <button type="button" class="btn btn-ghost" id="resetColors">Khôi phục màu cam mặc định</button>
        <p class="appearance-subtitle">Mẫu màu cập nhật ngay bên dưới. Lưu bản nháp để xem màu trên toàn website; bấm Áp dụng khi đã chọn xong.</p>
      <?php else: ?>
        <h2>Banner trang chủ</h2>
        <label class="appearance-check"><input type="checkbox" name="enabled" value="1" <?= $settings['enabled'] ? 'checked' : '' ?>> Dùng banner tùy chỉnh thay cho banner phim tự động</label>
        <p class="appearance-subtitle">Tối đa 8 banner. Ảnh ngang 16:9, JPG/PNG/WebP tối đa 2 MB. Thứ tự nhỏ hiển thị trước.</p>
        <div id="bannerList">
        <?php foreach ($settings['items'] as $item) renderBannerEditor($item, $movieOptions); ?>
        </div>
        <button type="button" class="btn btn-ghost" id="addBanner">+ Thêm banner</button>
      <?php endif; ?>
      </section>
      <div class="appearance-actions"><span id="appearanceStatus" role="status">Áp dụng chỉ cập nhật mục đang mở.</span><button class="btn btn-ghost" name="action" value="draft">Lưu bản nháp</button><button class="btn btn-accent" name="action" value="publish">Áp dụng lên website</button></div>
    </form>
    <aside class="appearance-preview"><div class="card"><h2>Xem trước website</h2><p class="appearance-subtitle">Lưu bản nháp để cập nhật bản xem trước. Chỉ quản trị viên xem được bản nháp.</p><div class="appearance-device"><button class="btn btn-ghost btn-sm" type="button" data-width="1280" aria-pressed="true">Máy tính</button><button class="btn btn-ghost btn-sm" type="button" data-width="375" aria-pressed="false">Điện thoại</button><a href="index.php?preview=1" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Mở rộng</a></div><div class="appearance-frame-wrap"><iframe id="appearanceFrame" title="Bản xem trước website" src="index.php?preview=1"></iframe></div></div></aside>
  </div>
</div>
<?php if ($tab === 'banners'): ?><template id="bannerTemplate"><?php renderBannerEditor(['id'=>'__ID__','title'=>'','description'=>'','order'=>0,'movie'=>'','enabled'=>true,'image'=>''], $movieOptions); ?></template><?php endif; ?>
<script src="<?= h(assetUrl('assets/js/appearance.js')) ?>"></script>
<?php adminPageFoot();
function renderBannerEditor($item, $movies) {
    $id = $item['id']; $prefix = 'banners[' . $id . ']';
    ?>
    <fieldset class="banner-editor"><legend>Banner</legend><input type="hidden" name="<?= h($prefix) ?>[id]" value="<?= h($id) ?>">
      <div class="form-group"><label for="image-<?= h($id) ?>">Ảnh banner</label><input id="image-<?= h($id) ?>" name="banner_<?= h($id) ?>" type="file" accept="image/jpeg,image/png,image/webp" data-image-preview="preview-<?= h($id) ?>"><img id="preview-<?= h($id) ?>" class="appearance-image banner-image" src="<?= h($item['image']) ?>" alt="Xem trước banner" <?= $item['image'] === '' ? 'hidden' : '' ?>></div>
      <?php field($prefix . '[title]','Tiêu đề',$item['title']); field($prefix . '[description]','Mô tả',$item['description'],'text',false); field($prefix . '[order]','Thứ tự',$item['order'],'number'); ?>
      <div class="form-group"><label>Phim liên kết</label><select name="<?= h($prefix) ?>[movie]"><option value="">Không liên kết phim</option><?php foreach ($movies as $key=>$name): ?><option value="<?= h($key) ?>" <?= (string)$key === (string)$item['movie'] ? 'selected' : '' ?>><?= h($name) ?></option><?php endforeach; ?></select></div>
      <label class="appearance-check"><input type="checkbox" name="<?= h($prefix) ?>[enabled]" value="1" <?= $item['enabled'] ? 'checked' : '' ?>> Hiển thị banner này</label><button type="button" class="btn btn-ghost btn-sm" data-remove-banner>Xóa banner</button>
    </fieldset>
    <?php
}

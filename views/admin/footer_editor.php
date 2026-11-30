
<div class="admin-content">
  <div class="page-header"><div><h1>Giao diện website</h1><p class="appearance-subtitle">Chỉnh sửa chân trang hiển thị trên website của rạp.</p></div><a class="btn btn-ghost" href="index.php?view=live" target="_blank" rel="noopener">Xem website</a></div>
  <?php showError($error); ?>
  <?php renderAppearanceNav('footer'); ?>
  <?php if ($saved): ?><div class="card appearance-success" role="status"><?= h($saved) ?></div><?php endif; ?>
  <div class="appearance-layout">
    <form method="post" id="footerEditor">
      <?php csrf(); ?>
      <?php foreach ($groups as $group => $keys): ?>
        <section class="card appearance-section"><h2><?= h($group) ?></h2>
          <?php if ($group === 'Mạng xã hội'): ?><p class="appearance-subtitle">Nhập liên kết HTTPS cho mạng xã hội hoặc số điện thoại Zalo để tự hiện nút có logo ở cạnh màn hình và chân trang. Để trống thì ẩn, không cần bật/tắt riêng.</p><?php endif; ?>
          <?php foreach ($keys as $key): [$label, $default, $limit] = footerFields()[$key]; $socialLabel = footerSocialPlatforms()[$key] ?? null; ?>
            <div class="form-group"><label for="setting-<?= $key ?>" class="<?= $socialLabel !== null ? 'social-field-label' : '' ?>"><?php if ($socialLabel !== null) echo footerSocialIcon($key); ?><?= h($label) ?></label>
              <?php if ($key === 'description'): ?><textarea id="setting-<?= $key ?>" name="<?= $key ?>" maxlength="<?= $limit ?>" rows="3"><?= h($settings[$key]) ?></textarea>
              <?php else: ?><input id="setting-<?= $key ?>" name="<?= $key ?>" type="<?= in_array($key, ['facebook','instagram','youtube','tiktok']) ? 'url' : ($key === 'email' ? 'email' : ($key === 'zalo' ? 'tel' : 'text')) ?>" value="<?= h($settings[$key]) ?>" maxlength="<?= $limit ?>" <?= $key === 'name' ? 'required' : '' ?> <?= $key === 'zalo' ? 'placeholder="0901234567 hoặc +84 901 234 567" inputmode="tel"' : '' ?>><?php endif; ?>
              <?php if ($key === 'zalo'): ?><p class="appearance-subtitle" id="zaloLinkHint">Hệ thống tự tạo liên kết Zalo từ số điện thoại. Không cần nhập đường dẫn.</p><?php endif; ?>
              <?php if ($socialLabel !== null): $testUrl=footerSocialUrl($key,$settings[$key]); ?><a id="socialTest-<?= $key ?>" class="social-test-link" href="<?= h($testUrl) ?>" target="_blank" rel="noopener noreferrer" <?= $testUrl === '' ? 'hidden' : '' ?>>Mở thử <?= h($socialLabel) ?></a><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </section>
      <?php endforeach; ?>
      <div class="appearance-actions"><span id="saveStatus" role="status">Chuẩn bị bản nháp hoặc áp dụng ngay.</span><button class="btn btn-ghost" name="action" value="draft">Lưu bản nháp</button><button class="btn btn-accent" name="action" value="publish">Áp dụng lên website</button></div>
    </form>
    <aside class="appearance-preview"><div class="card"><h2>Xem trước chân trang và liên hệ</h2><p class="appearance-subtitle">Bản xem trước cập nhật khi bạn nhập nội dung.</p><div id="footerPreview"><?php renderSiteFooter($settings); ?></div><div id="floatingContactPreview" class="floating-contact-preview-stage"><p class="appearance-subtitle">Vị trí nút liên hệ trên website</p><?php renderFloatingContacts($settings,true); ?></div></div></aside>
  </div>
</div>
<script src="<?= h(assetUrl('assets/js/footer_editor.js')) ?>"></script>
<?php adminPageFoot(); ?>

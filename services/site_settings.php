<?php
function footerFields() {
    return [
        'name' => ['Tên rạp', 'RẠP VIỆT CINEMA', 100],
        'description' => ['Giới thiệu ngắn', 'Trải nghiệm điện ảnh đỉnh cao với công nghệ chiếu phim tiên tiến, âm thanh vòm Dolby Atmos.', 1000],
        'weekday' => ['Giờ mở cửa thứ 2 – thứ 6', 'Thứ 2 - Thứ 6: 08:00 - 23:00', 150],
        'weekend' => ['Giờ mở cửa cuối tuần', 'Thứ 7 - Chủ nhật: 07:00 - 24:00', 150],
        'address' => ['Địa chỉ', '123 Đường ABC, Quận 1, TP.HCM', 300],
        'phone' => ['Số điện thoại', '(028) 1234 5678', 50],
        'email' => ['Email', 'info@rapviet.vn', 150],
        'facebook' => ['Facebook', '', 500],
        'instagram' => ['Instagram', '', 500],
        'youtube' => ['YouTube', '', 500],
        'tiktok' => ['TikTok', '', 500],
        'zalo' => ['Số điện thoại Zalo', '', 30],
        'copyright' => ['Dòng bản quyền', '© 2026 Rạp Việt Cinema. Đồ án Kỹ thuật phần mềm ứng dụng.', 500],
    ];
}
function footerSocialPlatforms() {
    return ['facebook'=>'Facebook','instagram'=>'Instagram','youtube'=>'YouTube','tiktok'=>'TikTok','zalo'=>'Zalo'];
}
function normalizeZaloPhone($value) {
    $value = trim($value);
    if ($value === '') return '';
    if (!preg_match('/^\+?[0-9 ().-]+$/D', $value)) throw new RuntimeException('Zalo: vui lòng nhập số điện thoại, ví dụ 0901234567.');
    $phone = preg_replace('/\D/', '', $value);
    if (strlen($phone) === 11 && str_starts_with($phone, '84')) $phone = '0' . substr($phone, 2);
    if (!preg_match('/^0[0-9]{9}$/D', $phone)) throw new RuntimeException('Zalo: nhập số điện thoại Việt Nam gồm 10 chữ số bắt đầu bằng 0, hoặc dạng +84.');
    return $phone;
}
function footerSocialUrl($key, $value) {
    if ($key === 'zalo') {
        try { $phone = normalizeZaloPhone($value); return $phone !== '' ? 'https://zalo.me/' . $phone : ''; }
        catch (RuntimeException $e) { return ''; }
    }
    return filter_var($value, FILTER_VALIDATE_URL) && strtolower(parse_url($value, PHP_URL_SCHEME) ?? '') === 'https' ? $value : '';
}
function footerSocialIcon($key) {
    $drawing = match ($key) {
        'facebook' => '<path d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.05V9.41c0-3.03 1.79-4.71 4.53-4.71 1.31 0 2.68.24 2.68.24V7.9h-1.51c-1.49 0-1.96.93-1.96 1.88v2.29h3.33l-.53 3.49h-2.8V24C19.61 23.1 24 18.1 24 12.07Z"/>',
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.2"/>',
        'youtube' => '<path d="M23 7a4 4 0 0 0-3-3c-3-.5-13-.5-16 0a4 4 0 0 0-3 3c-.5 3-.5 7 0 10a4 4 0 0 0 3 3c3 .5 13 .5 16 0a4 4 0 0 0 3-3c.5-3 .5-7 0-10Z"/><path d="m10 8 6 4-6 4Z" fill="var(--bg-2,#111827)"/>',
        'tiktok' => '<path d="M16 1h-4v14.5a3.5 3.5 0 1 1-3-3.46V8a7.5 7.5 0 1 0 7 7.5V8.7A10 10 0 0 0 22 11V7a6 6 0 0 1-6-6Z"/>',
        'zalo' => '<path d="M4 1h16a3 3 0 0 1 3 3v14a3 3 0 0 1-3 3H9l-6 3 1-3a3 3 0 0 1-3-3V4a3 3 0 0 1 3-3Z"/><text x="12" y="14.5" text-anchor="middle" font-family="Arial,sans-serif" font-size="8.5" font-weight="700" fill="#fff">Zalo</text>',
        default => '',
    };
    return '<svg class="footer-social-icon social-icon-' . h($key) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true" focusable="false">' . $drawing . '</svg>';
}
function renderFloatingContacts($settings, $preview = false) {
    $links = [];
    foreach (footerSocialPlatforms() as $key=>$label) $links[$key] = footerSocialUrl($key, $settings[$key] ?? '');
    ?>
<aside class="floating-contacts <?= $preview ? 'floating-contacts-preview' : '' ?>" data-floating-contacts aria-label="Liên hệ với rạp" <?= !array_filter($links) ? 'hidden' : '' ?>>
  <?php foreach (footerSocialPlatforms() as $key=>$platform): $label = $key === 'zalo' ? 'Chat Zalo' : 'Mở '.$platform; $url = $links[$key]; ?>
    <a class="floating-contact floating-contact-<?= $key ?>" data-floating-contact="<?= $key ?>" href="<?= h($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= h($label) ?>" <?= $url === '' ? 'hidden' : '' ?>><?= footerSocialIcon($key) ?><span class="floating-contact-label"><?= h($label) ?></span></a>
  <?php endforeach; ?>
</aside>
<?php
}
function footerSettings($draft = false) {
    $defaults = array_map(fn($field) => $field[1], footerFields());
    try {
        $stored = settingRecord($draft ? 'footer_draft' : 'footer');
        if ($draft && $stored === false) return footerSettings();
        $values = $stored ? json_decode($stored, true) : [];
        if (!is_array($values)) return $defaults;
        foreach ($defaults as $key => $value) {
            if (isset($values[$key]) && is_string($values[$key])) $defaults[$key] = $values[$key];
        }
    } catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? 0) !== 1146) throw $e;
    }
    return $defaults;
}
function renderSiteFooter($settings) {
    $socialUrls = [];
    foreach (footerSocialPlatforms() as $key=>$label) $socialUrls[$key] = footerSocialUrl($key, $settings[$key] ?? '');
    ?>
<footer class="pub-footer">
  <div class="foot-grid">
    <div><h4 data-footer="name"><?= h($settings['name']) ?></h4><p data-footer="description"><?= h($settings['description']) ?></p></div>
    <div><h4>Giờ mở cửa</h4><p><span data-footer="weekday"><?= h($settings['weekday']) ?></span><br><span data-footer="weekend"><?= h($settings['weekend']) ?></span></p></div>
    <div><h4>Liên hệ</h4><p><span data-footer="address"><?= h($settings['address']) ?></span><br><span data-footer="phone"><?= h($settings['phone']) ?></span><br><span data-footer="email"><?= h($settings['email']) ?></span></p></div>
    <div data-social-column <?= !array_filter($socialUrls) ? 'hidden' : '' ?>><h4>Theo dõi chúng tôi</h4><p class="footer-socials">
      <?php foreach (footerSocialPlatforms() as $key=>$label): $url = $socialUrls[$key]; ?>
        <a data-social="<?= $key ?>" href="<?= h($url) ?>" target="_blank" rel="noopener noreferrer" <?= $url === '' ? 'hidden' : '' ?>><?= footerSocialIcon($key) ?><span><?= $label ?></span></a>
      <?php endforeach; ?>
    </p></div>
  </div>
  <div class="foot-bottom" data-footer="copyright"><?= h($settings['copyright']) ?></div>
</footer>
<?php
}

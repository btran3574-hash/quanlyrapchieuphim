<?php
function appearanceDefaults($section) {
    return match ($section) {
        'identity' => ['name'=>'', 'slogan'=>'CINEMA', 'logo'=>'', 'favicon'=>''],
        'banners' => ['enabled'=>false, 'items'=>[]],
        'notice' => ['enabled'=>false, 'text'=>'', 'type'=>'info', 'start'=>'', 'end'=>''],
        'home' => ['hero_title'=>'Phim nổi bật', 'movies_title'=>'Phim & lịch chiếu', 'schedule_title'=>'Lịch chiếu sắp tới', 'movie_limit'=>12, 'schedule_limit'=>8, 'show_hero'=>true, 'show_schedule'=>true, 'featured'=>[]],
        'colors' => ['preset'=>'orange', 'accent'=>'#f97316', 'button'=>'#ea580c'],
        default => throw new RuntimeException('Mục giao diện không hợp lệ.'),
    };
}
function appearanceRead($section, $draft = false) {
    $defaults = appearanceDefaults($section);
    try {
        $key = 'appearance_' . $section . ($draft ? '_draft' : '_live');
        $raw = settingRecord($key);
        if ($raw === false && $draft) return appearanceRead($section);
        $value = $raw ? json_decode($raw, true) : [];
        return is_array($value) ? array_replace($defaults, array_intersect_key($value, $defaults)) : $defaults;
    } catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? 0) !== 1146) throw $e;
        return $defaults;
    }
}
function appearancePreview() {
    return input('preview', $_GET) === '1' && (currentUser()['VaiTro'] ?? '') === 'QuanTriVien';
}
function appearancePublic($section) {
    return appearanceRead($section, appearancePreview());
}
function appearanceWrite($section, $value, $draft) {
    forgetSettingRecord('appearance_' . $section . ($draft ? '_draft' : '_live'));
    query('INSERT INTO caidatgiaodien (MaCaiDat,NoiDung) VALUES (?,?) ON DUPLICATE KEY UPDATE NoiDung=VALUES(NoiDung)', [
        'appearance_' . $section . ($draft ? '_draft' : '_live'),
        json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    ]);
}
function appearanceText($source, $key, $limit, $required = false) {
    if (isset($source[$key]) && !is_string($source[$key])) throw new RuntimeException('Nội dung nhập không hợp lệ.');
    $value = trim($source[$key] ?? '');
    if (($required && $value === '') || mb_strlen($value) > $limit) throw new RuntimeException('Vui lòng điền đủ nội dung và tuân thủ giới hạn ký tự.');
    return $value;
}
function appearanceNoticeActive($notice, $now = null) {
    $now = $now ?? date('Y-m-d\TH:i');
    return $notice['enabled'] && $notice['text'] !== '' && ($notice['start'] === '' || $now >= $notice['start']) && ($notice['end'] === '' || $now <= $notice['end']);
}
function renderAppearanceNav($active) {
    $tabs = ['identity'=>'Nhận diện rạp', 'banners'=>'Banner trang chủ', 'home'=>'Nội dung trang chủ', 'notice'=>'Thông báo', 'colors'=>'Màu sắc', 'footer'=>'Chân trang'];
    echo '<nav class="appearance-tabs" aria-label="Các mục giao diện">';
    foreach ($tabs as $key=>$label) echo '<a class="btn ' . ($active === $key ? 'btn-accent' : 'btn-ghost') . '" href="giaodien.php?tab=' . $key . '"' . ($active === $key ? ' aria-current="page"' : '') . '>' . h($label) . '</a>';
    echo '</nav>';
}
function appearanceColorPresets() {
    return [
        'orange'=>['Cam điện ảnh','#f97316','#ea580c'],
        'purple'=>['Tím hiện đại','#a78bfa','#7c3aed'],
        'blue'=>['Xanh đại dương','#60a5fa','#2563eb'],
        'emerald'=>['Xanh ngọc','#34d399','#047857'],
        'rose'=>['Hồng ruby','#fb7185','#be123c'],
    ];
}
function appearanceContrastText($color) {
    $rgb = sscanf($color, '#%02x%02x%02x');
    $linear = array_map(function ($value) { $v = $value / 255; return $v <= 0.04045 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4); }, $rgb);
    $luminance = .2126 * $linear[0] + .7152 * $linear[1] + .0722 * $linear[2];
    return ($luminance + .05) / .05 > 1.05 / ($luminance + .05) ? '#000000' : '#ffffff';
}
function appearanceThemeCss($settings) {
    $defaults = appearanceDefaults('colors');
    foreach (['accent','button'] as $key) if (!is_string($settings[$key] ?? null) || !preg_match('/^#[0-9a-f]{6}$/i', $settings[$key])) $settings[$key] = $defaults[$key];
    $accent = $settings['accent']; $button = $settings['button'];
    [$r,$g,$b] = sscanf($accent, '#%02x%02x%02x');
    $hover = '#' . implode('', array_map(fn($value)=>sprintf('%02x', (int)round($value * .85)), sscanf($button, '#%02x%02x%02x')));
    return ':root{--accent:' . $accent . ';--accent-2:' . $button . ';--accent-soft:rgba(' . "$r,$g,$b" . ',.15);--button:' . $button . ';--button-hover:' . $hover . ';--button-text:' . appearanceContrastText($button) . ';--accent-text:' . appearanceContrastText($accent) . ';}';
}

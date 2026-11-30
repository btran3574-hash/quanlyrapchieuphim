<?php
require __DIR__ . '/admin_app.php';
if (input('tab', $_GET) !== '' && input('tab', $_GET) !== 'footer') {
    require __DIR__ . '/appearance_editor.php';
    exit;
}
$settings = footerSettings(true);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    try {
        $action = input('action');
        if (!in_array($action, ['draft','publish'], true)) throw new RuntimeException('Thao tác không hợp lệ.');
        foreach (footerFields() as $key => [$label, $default, $limit]) {
            if (!isset($_POST[$key]) || !is_string($_POST[$key])) throw new RuntimeException('Nội dung không hợp lệ: ' . $label);
            $settings[$key] = input($key);
            if (mb_strlen($settings[$key]) > $limit) throw new RuntimeException($label . ' tối đa ' . $limit . ' ký tự.');
        }
        if ($settings['name'] === '') throw new RuntimeException('Vui lòng nhập tên rạp.');
        if ($settings['email'] !== '' && !filter_var($settings['email'], FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Email không hợp lệ.');
        $settings['zalo'] = normalizeZaloPhone($settings['zalo']);
        foreach (['facebook','instagram','youtube','tiktok'] as $key) {
            $url = $settings[$key];
            if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || strtolower(parse_url($url, PHP_URL_SCHEME) ?? '') !== 'https')) throw new RuntimeException('Liên kết mạng xã hội phải là địa chỉ HTTPS hợp lệ.');
        }
        $encoded = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $pdo->beginTransaction();
        query("INSERT INTO caidatgiaodien (MaCaiDat,NoiDung) VALUES ('footer_draft',?) ON DUPLICATE KEY UPDATE NoiDung=VALUES(NoiDung)", [$encoded]);
        if ($action === 'publish') query("INSERT INTO caidatgiaodien (MaCaiDat,NoiDung) VALUES ('footer',?) ON DUPLICATE KEY UPDATE NoiDung=VALUES(NoiDung)", [$encoded]);
        logAudit($action,'giaodien','footer',$action==='publish'?'Xuất bản chân trang website.':'Lưu nháp chân trang website.');
        $pdo->commit();
        $_SESSION['footer_saved'] = $action === 'publish' ? 'Đã áp dụng chân trang lên website.' : 'Đã lưu bản nháp chân trang. Website công khai chưa thay đổi.';
        redirect('giaodien.php?tab=footer');
    } catch (Throwable $e) { $error = errorMessage($e); }
}
$saved = $_SESSION['footer_saved'] ?? '';
unset($_SESSION['footer_saved']);
adminPageHead('Giao diện website');
$groups = [
    'Thông tin rạp' => ['name', 'description'],
    'Giờ mở cửa' => ['weekday', 'weekend'],
    'Thông tin liên hệ' => ['address', 'phone', 'email'],
    'Mạng xã hội' => ['facebook', 'instagram', 'youtube', 'tiktok', 'zalo'],
    'Bản quyền' => ['copyright'],
];
require APP_ROOT . '/views/admin/footer_editor.php';

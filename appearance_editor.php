<?php
require_once __DIR__ . '/services/poster_upload.php';
$tab = input('tab', $_GET);
if (!in_array($tab, ['identity','banners','notice','home','colors'], true)) { http_response_code(404); exit('Không tìm thấy mục giao diện.'); }
$settings = appearanceRead($tab, true);
$error = '';
$uploads = [];
$movieOptions = query("SELECT MaPhim,TenPhim FROM phim WHERE TrangThai<>'NgungChieu' ORDER BY TenPhim")->fetchAll(PDO::FETCH_KEY_PAIR);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    try {
        $action = input('action');
        if (!in_array($action, ['draft','publish'], true)) throw new RuntimeException('Thao tác không hợp lệ.');
        if ($tab === 'identity') {
            $settings['name'] = appearanceText($_POST, 'brand_name', 100, true);
            $settings['slogan'] = appearanceText($_POST, 'slogan', 150);
            foreach (['logo','favicon'] as $key) {
                if (input('remove_' . $key) === '1') $settings[$key] = '';
                $image = uploadPoster($_FILES[$key] ?? null);
                if ($image !== null) { $uploads[] = $image; $settings[$key] = $image; }
            }
        } elseif ($tab === 'notice') {
            $settings = ['enabled'=>input('enabled') === '1', 'text'=>appearanceText($_POST, 'text', 500), 'type'=>input('type'), 'start'=>input('start'), 'end'=>input('end')];
            if (!in_array($settings['type'], ['info','promo','important'], true)) throw new RuntimeException('Loại thông báo không hợp lệ.');
            if ($settings['enabled'] && $settings['text'] === '') throw new RuntimeException('Vui lòng nhập nội dung thông báo.');
            foreach (['start','end'] as $key) if ($settings[$key] !== '' && !validDate($settings[$key], 'Y-m-d\TH:i')) throw new RuntimeException('Thời gian thông báo không hợp lệ.');
            if ($settings['start'] !== '' && $settings['end'] !== '' && $settings['start'] > $settings['end']) throw new RuntimeException('Thời gian kết thúc phải sau thời gian bắt đầu.');
        } elseif ($tab === 'home') {
            $settings = [
                'hero_title'=>appearanceText($_POST, 'hero_title', 100, true),
                'movies_title'=>appearanceText($_POST, 'movies_title', 100, true),
                'schedule_title'=>appearanceText($_POST, 'schedule_title', 100, true),
                'show_hero'=>input('show_hero') === '1',
                'show_schedule'=>input('show_schedule') === '1',
            ];
            foreach (['movie_limit'=>60, 'schedule_limit'=>24] as $key=>$max) {
                $value = filter_var(input($key), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>$max]]);
                if ($value === false) throw new RuntimeException('Số lượng hiển thị phải từ 1 đến ' . $max . '.');
                $settings[$key] = $value;
            }
            $selected = $_POST['featured'] ?? [];
            if (!is_array($selected) || count($selected) > 5) throw new RuntimeException('Chỉ chọn tối đa 5 phim nổi bật.');
            $settings['featured'] = [];
            foreach ($selected as $id) {
                if (!is_string($id)) throw new RuntimeException('Phim nổi bật không hợp lệ.');
                if ($id === '') continue;
                if (!isset($movieOptions[$id])) throw new RuntimeException('Phim nổi bật không còn hiển thị. Vui lòng chọn lại.');
                if (in_array($id, $settings['featured'], true)) throw new RuntimeException('Mỗi phim chỉ chọn một lần trong danh sách nổi bật.');
                $settings['featured'][] = $id;
            }
        } elseif ($tab === 'colors') {
            $settings = ['preset'=>input('preset'), 'accent'=>input('accent'), 'button'=>input('button')];
            if (!isset(appearanceColorPresets()[$settings['preset']]) && $settings['preset'] !== 'custom') throw new RuntimeException('Mẫu phối màu không hợp lệ.');
            foreach (['accent','button'] as $key) {
                if (!preg_match('/^#[0-9a-f]{6}$/i', $settings[$key])) throw new RuntimeException('Màu phải đúng định dạng #RRGGBB.');
                $settings[$key] = strtolower($settings[$key]);
            }
        } else {
            $rows = $_POST['banners'] ?? [];
            if (!is_array($rows) || count($rows) > 8) throw new RuntimeException('Chỉ được tạo tối đa 8 banner.');
            $existing = array_column($settings['items'], null, 'id');
            $items = []; $seen = [];
            foreach ($rows as $row) {
                if (!is_array($row)) throw new RuntimeException('Banner không hợp lệ.');
                $id = appearanceText($row, 'id', 32, true);
                if (!preg_match('/^[a-f0-9]{16}$/', $id) || isset($seen[$id])) throw new RuntimeException('Mã banner không hợp lệ.');
                $seen[$id] = true;
                $item = ['id'=>$id, 'title'=>appearanceText($row, 'title', 150, true), 'description'=>appearanceText($row, 'description', 600), 'movie'=>appearanceText($row, 'movie', 20), 'enabled'=>($row['enabled'] ?? '') === '1', 'image'=>$existing[$id]['image'] ?? ''];
                $order = filter_var($row['order'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>999]]);
                if ($order === false) throw new RuntimeException('Thứ tự banner phải từ 0 đến 999.');
                $item['order'] = $order;
                if ($item['movie'] !== '' && !isset($movieOptions[$item['movie']])) throw new RuntimeException('Phim liên kết không còn hiển thị. Vui lòng chọn lại.');
                $image = uploadPoster($_FILES['banner_' . $id] ?? null);
                if ($image !== null) { $uploads[] = $image; $item['image'] = $image; }
                $items[] = $item;
            }
            usort($items, fn($a,$b)=>$a['order'] <=> $b['order']);
            $settings = ['enabled'=>input('enabled') === '1', 'items'=>$items];
            foreach ($items as $item) if ($item['image'] === '') throw new RuntimeException('Vui lòng chọn ảnh cho từng banner hoặc xóa banner chưa hoàn tất.');
            if ($settings['enabled'] && !array_filter($items, fn($item)=>$item['enabled'])) throw new RuntimeException('Cần ít nhất một banner đang bật để thay thế banner tự động.');
        }
        $pdo->beginTransaction();
        appearanceWrite($tab, $settings, true);
        if ($action === 'publish') appearanceWrite($tab, $settings, false);
        logAudit($action,'giaodien',$tab,($action==='publish'?'Xuất bản':'Lưu nháp').' mục '.$tab.'.');
        $pdo->commit();
        $_SESSION['appearance_message'] = $action === 'publish' ? 'Đã áp dụng mục này lên website.' : 'Đã lưu bản nháp. Website công khai chưa thay đổi.';
        redirect('giaodien.php?tab=' . $tab);
    } catch (Throwable $e) {
        $error = errorMessage($e);
        $settings = array_replace(appearanceDefaults($tab), $settings);
        // Restore persisted image references after removing newly uploaded files.
        foreach ($uploads as $path) if (is_file(__DIR__ . '/' . $path)) unlink(__DIR__ . '/' . $path);
        $stored = appearanceRead($tab, true);
        if ($tab === 'identity') foreach (['logo','favicon'] as $key) $settings[$key] = $stored[$key];
        if ($tab === 'banners') {
            $oldImages = array_column($stored['items'], 'image', 'id');
            foreach ($settings['items'] as &$item) $item['image'] = $oldImages[$item['id']] ?? '';
            unset($item);
        }
    }
}
adminPageHead('Giao diện website');
require APP_ROOT . '/views/admin/appearance.php';

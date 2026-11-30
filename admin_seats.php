<?php
expireReservations();
$rooms = query('SELECT r.*,COUNT(g.MaGhe) AS SoGhe FROM phongchieu r LEFT JOIN ghe g ON g.MaPhong=r.MaPhong GROUP BY r.MaPhong,r.TenPhong,r.LoaiPhong,r.TrangThai ORDER BY r.TenPhong')->fetchAll();
$roomMap = array_column($rooms, null, 'MaPhong');
$roomId = 0; $error = ''; $editing = null; $formData = []; $bulkData = [];
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? input('action') : '';
try {
    $requestedRoom = $_SERVER['REQUEST_METHOD'] === 'POST' ? input('MaPhong') : input('phong', $_GET);
    if ($requestedRoom !== '') $roomId = positiveInt($requestedRoom);
    elseif (input('sua', $_GET) !== '') {
        $seatId = positiveInt(input('sua', $_GET));
        $roomId = (int)query('SELECT MaPhong FROM ghe WHERE MaGhe=?', [$seatId])->fetchColumn();
        if (!$roomId) throw new RuntimeException('Ghế không còn tồn tại.');
    } elseif ($rooms) $roomId = (int)$rooms[0]['MaPhong'];
    if ($roomId && !isset($roomMap[$roomId])) throw new RuntimeException('Phòng không tồn tại.');
} catch (Throwable $e) { $roomId = 0; $error = errorMessage($e); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $formData = $action === 'save' ? $_POST : [];
    $bulkData = $action === 'bulk' ? $_POST : [];
    try {
        if (!$roomId || !isset($roomMap[$roomId])) throw new RuntimeException('Vui lòng chọn phòng hợp lệ.');
        if (!in_array($action, ['save','delete','bulk','batch'], true)) throw new RuntimeException('Thao tác không hợp lệ.');
        $pdo->beginTransaction();
        if (!query('SELECT MaPhong FROM phongchieu WHERE MaPhong=? FOR UPDATE', [$roomId])->fetchColumn()) throw new RuntimeException('Phòng không còn tồn tại.');
        if ($action === 'bulk') {
            $first = strtoupper(input('HangTu')); $last = strtoupper(input('HangDen'));
            if (!preg_match('/^[A-Z]$/', $first) || !preg_match('/^[A-Z]$/', $last) || $first > $last) throw new RuntimeException('Chọn hàng từ A đến Z, hàng cuối không đứng trước hàng đầu.');
            $perRow = filter_var(input('MoiHang'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>50]]);
            $firstNumber = filter_var(input('SoBatDau'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>999]]);
            if ($perRow === false || $firstNumber === false) throw new RuntimeException('Mỗi hàng có 1–50 ghế; số bắt đầu từ 1–999.');
            $total = (ord($last) - ord($first) + 1) * $perRow;
            if ($total > 1000) throw new RuntimeException('Mỗi lần chỉ tạo tối đa 1.000 ghế.');
            $type = input('LoaiGhe');
            if (!in_array($type, appConfig('statuses.seat_type'), true)) throw new RuntimeException('Loại ghế không hợp lệ.');
            $existing = [];
            foreach (query('SELECT HangGhe,SoGhe FROM ghe WHERE MaPhong=? FOR UPDATE', [$roomId])->fetchAll() as $seat) $existing[$seat['HangGhe'] . ':' . $seat['SoGhe']] = true;
            $insert = $pdo->prepare("INSERT INTO ghe (MaPhong,HangGhe,SoGhe,LoaiGhe,TrangThai) VALUES (?,?,?,?,'SuDung')");
            $created = $skipped = 0;
            for ($row = ord($first); $row <= ord($last); $row++) {
                for ($number = $firstNumber; $number < $firstNumber + $perRow; $number++) {
                    if (isset($existing[chr($row) . ':' . $number])) { $skipped++; continue; }
                    $insert->execute([$roomId,chr($row),$number,$type]); $created++;
                }
            }
            $message = "Đã tạo $created ghế mới; bỏ qua $skipped ghế đã có. Loại và trạng thái ghế cũ được giữ nguyên.";
        } elseif ($action === 'batch') {
            $selected = $_POST['seats'] ?? [];
            if (!is_array($selected) || !$selected || count($selected) > 500) throw new RuntimeException('Chọn từ 1 đến 500 ghế để chỉnh sửa.');
            $ids = array_values(array_unique(array_map(function ($id) {
                if (!is_string($id)) throw new RuntimeException('Danh sách ghế không hợp lệ.');
                return positiveInt($id);
            }, $selected)));
            $type = input('BatchLoaiGhe'); $status = input('BatchTrangThai');
            foreach (['BatchLoaiGhe','BatchTrangThai'] as $key) if (isset($_POST[$key]) && !is_string($_POST[$key])) throw new RuntimeException('Thuộc tính ghế không hợp lệ.');
            if (!in_array($type, ['', 'Thuong','VIP'], true) || !in_array($status, ['', 'SuDung','BaoTri'], true) || ($type === '' && $status === '')) throw new RuntimeException('Chọn loại ghế hoặc trạng thái cần thay đổi.');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $locked = query("SELECT * FROM ghe WHERE MaPhong=? AND MaGhe IN ($placeholders) ORDER BY MaGhe FOR UPDATE", array_merge([$roomId], $ids))->fetchAll();
            if (count($locked) !== count($ids)) throw new RuntimeException('Có ghế không tồn tại hoặc không thuộc phòng đang chọn. Vui lòng chọn lại.');
            if ($status === 'BaoTri') {
                $blocked = query("SELECT DISTINCT CONCAT(g.HangGhe,g.SoGhe) AS TenGhe FROM ghe g JOIN ve v ON v.MaGhe=g.MaGhe JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu WHERE g.MaPhong=? AND g.MaGhe IN ($placeholders) AND g.TrangThai<>'BaoTri' AND s.TrangThai<>'DaHuy' AND s.ThoiGianKetThuc>NOW()", array_merge([$roomId],$ids))->fetchAll(PDO::FETCH_COLUMN);
                if ($blocked) throw new RuntimeException('Chưa thể bảo trì ghế ' . implode(', ', array_slice($blocked,0,10)) . ': còn vé cho suất chưa kết thúc. Chưa cập nhật ghế nào.');
            }
            $sets = []; $values = [];
            if ($type !== '') { $sets[] = 'LoaiGhe=?'; $values[] = $type; }
            if ($status !== '') { $sets[] = 'TrangThai=?'; $values[] = $status; }
            query('UPDATE ghe SET ' . implode(',',$sets) . " WHERE MaPhong=? AND MaGhe IN ($placeholders)", array_merge($values,[$roomId],$ids));
            $message = 'Đã áp dụng thay đổi cho ' . count($ids) . ' ghế.';
        } else {
            $id = positiveInt(input('id'));
            $old = query('SELECT * FROM ghe WHERE MaGhe=? AND MaPhong=? FOR UPDATE', [$id,$roomId])->fetch();
            if (!$old) throw new RuntimeException('Ghế không tồn tại trong phòng đang chọn.');
            if ($action === 'delete') {
                if (!$old) throw new RuntimeException('Vui lòng chọn ghế cần xóa.');
                if (query('SELECT COUNT(*) FROM ve WHERE MaGhe=?', [$id])->fetchColumn()) throw new RuntimeException('Ghế đã có vé nên không thể xóa.');
                query('DELETE FROM ghe WHERE MaGhe=? AND MaPhong=?', [$id,$roomId]);
                $message = 'Đã xóa ghế ' . $old['HangGhe'] . $old['SoGhe'] . '.';
            } else {
                $row = strtoupper(input('HangGhe')); $number = positiveInt(input('SoGhe'));
                $type = input('LoaiGhe'); $status = input('TrangThai');
                if (!preg_match('/^[A-Z]$/', $row)) throw new RuntimeException('Hàng ghế phải là một chữ từ A đến Z.');
                if (!in_array($type, appConfig('statuses.seat_type'), true) || !in_array($status, appConfig('statuses.seat'), true)) throw new RuntimeException('Loại hoặc trạng thái ghế không hợp lệ.');
                if ($old && ($row !== $old['HangGhe'] || $number != $old['SoGhe']) && query('SELECT COUNT(*) FROM ve WHERE MaGhe=?', [$id])->fetchColumn()) throw new RuntimeException('Ghế đã có vé: không được thay đổi vị trí.');
                if ($status === 'BaoTri' && (!$old || $old['TrangThai'] !== 'BaoTri') && query("SELECT COUNT(*) FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu WHERE v.MaGhe=? AND s.TrangThai<>'DaHuy' AND s.ThoiGianKetThuc>NOW()", [$id])->fetchColumn()) throw new RuntimeException('Ghế đang có vé cho suất chưa kết thúc, chưa thể chuyển sang bảo trì.');
                query('UPDATE ghe SET HangGhe=?,SoGhe=?,LoaiGhe=?,TrangThai=? WHERE MaGhe=? AND MaPhong=?', [$row,$number,$type,$status,$id,$roomId]);
                $message = 'Đã lưu ghế ' . $row . $number . '.';
            }
        }
        logAudit($action==='save'?'update':$action,'ghe',$roomId,'Phòng #'.$roomId.': '.$message);
        $pdo->commit();
        $_SESSION['seats_message'] = $message;
        redirect('ghe.php?phong=' . $roomId);
    } catch (Throwable $e) {
        $error = errorMessage($e);
        if ($action === 'save' && ctype_digit(input('id')) && input('id') !== '0') $editing = query('SELECT * FROM ghe WHERE MaGhe=? AND MaPhong=?', [input('id'),$roomId])->fetch() ?: null;
    }
} elseif ($roomId && input('sua', $_GET) !== '') {
    try {
        $id = positiveInt(input('sua', $_GET));
        $editing = query('SELECT * FROM ghe WHERE MaGhe=? AND MaPhong=?', [$id,$roomId])->fetch();
        if (!$editing) throw new RuntimeException('Ghế không tồn tại trong phòng đang chọn.');
        $formData = $editing;
    } catch (Throwable $e) { $error = errorMessage($e); }
}
$seats = $roomId ? query('SELECT * FROM ghe WHERE MaPhong=? ORDER BY HangGhe,SoGhe', [$roomId])->fetchAll() : [];
$rows = []; $vip = $maintenance = 0;
foreach ($seats as $seat) { $rows[$seat['HangGhe']][] = $seat; $vip += $seat['LoaiGhe'] === 'VIP'; $maintenance += $seat['TrangThai'] === 'BaoTri'; }
$batchMode = $action === 'batch';
$batchSelected = [];
if ($batchMode && is_array($_POST['seats'] ?? null)) {
    $validIds = array_column($seats, 'MaGhe');
    foreach ($_POST['seats'] as $selected) if (is_string($selected) && ctype_digit($selected) && in_array((int)$selected, $validIds)) $batchSelected[] = (int)$selected;
    $batchSelected = array_values(array_unique($batchSelected));
}
adminPageHead('Quản lý ghế');
require APP_ROOT . '/views/admin/seats.php';

<?php
function h($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function input($key, $source = null) {
    $source = $source ?? $_POST;
    return isset($source[$key]) && (is_string($source[$key]) || is_int($source[$key])) ? trim((string) $source[$key]) : '';
}
function query($sql, $params = []) {
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function redirect($url) { header('Location: ' . $url); exit; }
function flash($message) { $_SESSION['flash'] = $message; }
function csrf() { echo '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }
function checkCsrf() {
    if (!hash_equals($_SESSION['csrf'], input('csrf'))) {
        http_response_code(403);
        exit('Biểu mẫu hết hạn hoặc không hợp lệ. Vui lòng tải lại trang.');
    }
}
function positiveInt($value) {
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if ($id === false) throw new RuntimeException('Mã hoặc số lượng không hợp lệ.');
    return $id;
}
function validDate($value, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat('!' . $format, $value);
    return $d && $d->format($format) === $value && substr($value, 0, 4) >= '1000';
}
function money($value) {
    $amount = (float) $value;
    return number_format($amount, $amount == floor($amount) ? 0 : 2, ',', '.') . ' đ';
}
function errorMessage($e) {
    global $pdo;
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e instanceof PDOException) {
        $code = (int) ($e->errorInfo[1] ?? 0);
        if ($code === 1062) return 'Dữ liệu bị trùng (tên, email, vị trí ghế hoặc ghế đã được đặt).';
        if ($code === 1451) return 'Không thể xóa vì dữ liệu đã được sử dụng. Hãy đổi trạng thái nếu cần.';
        if ($code === 1452) return 'Dữ liệu liên quan không còn tồn tại. Vui lòng tải lại trang.';
        error_log($e->getMessage());
        return 'Không thể hoàn tất thao tác. Vui lòng tải lại trang và thử lại.';
    }
    return $e->getMessage();
}

function appConfig($key) {
 $value=$GLOBALS['APP_CONFIG'];
 foreach(explode('.', $key) as $segment) { if(!is_array($value)||!array_key_exists($segment,$value)) throw new InvalidArgumentException('Unknown application setting: '.$key); $value=$value[$segment]; }
 return $value;
}
function assetUrl($path) {
 $relative=ltrim($path,'/');
 return $relative.'?v='.filemtime(APP_ROOT.'/'.$relative);
}
function likePattern($value) { return '%' . strtr($value,['!'=>'!!','%'=>'!%','_'=>'!_']) . '%'; }

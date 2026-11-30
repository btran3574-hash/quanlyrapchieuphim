<?php
// Returns a new relative path, or null when no file was selected.
function uploadPoster($file) {
    if ($file === null) return null;
    if (!is_array($file) || !isset($file['error']) || !is_int($file['error'])) {
        throw new RuntimeException('Dữ liệu ảnh tải lên không hợp lệ.');
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new RuntimeException('Ảnh poster không được vượt quá 2 MB.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Tải ảnh chưa hoàn tất. Vui lòng chọn lại ảnh.');
    $tmp = $file['tmp_name'] ?? null;
    if (!is_string($tmp) || !is_uploaded_file($tmp)) throw new RuntimeException('File tải lên không hợp lệ.');
    $size = filesize($tmp);
    if (!$size || $size > 2 * 1024 * 1024) throw new RuntimeException('Ảnh poster phải có dung lượng từ 1 byte đến 2 MB.');
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $info = @getimagesize($tmp);
    if (!isset($types[$mime]) || !$info || ($info['mime'] ?? '') !== $mime) {
        throw new RuntimeException('Chỉ chấp nhận file ảnh JPG, PNG hoặc WebP hợp lệ.');
    }
    $directory = dirname(__DIR__) . '/images/posters';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu poster.');
    }
    $path = 'images/posters/' . bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($tmp, dirname(__DIR__) . '/' . $path)) throw new RuntimeException('Không thể lưu ảnh poster. Vui lòng thử lại.');
    return $path;
}

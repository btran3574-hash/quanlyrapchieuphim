<?php
function validateAccount($name, $email, $password, $requirePassword = true) {
    if (trim($name) === '' || mb_strlen($name) > 100 || preg_match('/[\x00-\x1F\x7F]/', $name)) throw new RuntimeException('Tên đăng nhập phải có 1–100 ký tự và không chứa ký tự điều khiển.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) throw new RuntimeException('Email không hợp lệ hoặc dài hơn 100 ký tự.');
    if (($requirePassword || $password !== '') && (mb_strlen($password) < appConfig('password.min_chars') || strlen($password) > appConfig('password.max_bytes') || str_contains($password, "\0"))) throw new RuntimeException('Mật khẩu cần ít nhất '.appConfig('password.min_chars').' ký tự và tối đa '.appConfig('password.max_bytes').' byte.');
}
function verifyAccountPassword($password, $stored) {
    if ($password === '' || !is_string($stored)) return false;
    if (password_get_info($stored)['algo'] !== null) return password_verify($password, $stored);
    // Transitional support for existing accounts; upgrade on successful login.
    return hash_equals($stored, $password);
}
function accountPasswordHash($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/account_validation.php';
$count = 0;
try {
    $pdo->beginTransaction();
    foreach ($pdo->query('SELECT MaTaiKhoan,MatKhau FROM taikhoan FOR UPDATE')->fetchAll() as $account) {
        if (password_get_info($account['MatKhau'])['algo'] !== null) continue;
        if (strlen($account['MatKhau']) > 72 || str_contains($account['MatKhau'], "\0")) throw new RuntimeException('A legacy password requires manual migration; no accounts changed.');
        $stmt = $pdo->prepare('UPDATE taikhoan SET MatKhau=? WHERE MaTaiKhoan=?');
        $stmt->execute([accountPasswordHash($account['MatKhau']),$account['MaTaiKhoan']]);
        $count++;
    }
    $pdo->commit();
    echo "Migrated $count account passwords. Existing passwords remain valid.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $e->getMessage() . "\n"); exit(1);
}

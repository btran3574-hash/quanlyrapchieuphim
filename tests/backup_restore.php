<?php
// Restore tests operate exclusively on a randomly named disposable database.
if (PHP_SAPI!=='cli') exit(1);
$project=dirname(__DIR__);
require $project.'/db.php';
require $project.'/includes/support.php';
require $project.'/includes/settings_cache.php';
require $project.'/includes/auth.php';
require $project.'/services/audit_service.php';
$testName='cinema_restore_test_'.bin2hex(random_bytes(6));
$tempRoot=sys_get_temp_dir().'/'.$testName;
define('APP_ROOT',$tempRoot);
require $project.'/services/backup_service.php';
function verifyBackupTest($condition,$message) {if (!$condition) throw new RuntimeException($message);}
function rejectsBackupTest($callback) {try {$callback();} catch (Throwable $e) {return;} throw new RuntimeException('Expected operation to be rejected.');}
$created=false;
try {
    verifyBackupTest((bool)preg_match('/^cinema_restore_test_[a-f0-9]{12}$/D',$testName),'Invalid test database name.');
    $pdo->exec('CREATE DATABASE `'.$testName.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$created=true;
    $schema=file_get_contents($project.'/schema.sql');
    $schema=str_replace(['CREATE DATABASE IF NOT EXISTS QuanLyRapPhim','USE QuanLyRapPhim;'],['CREATE DATABASE IF NOT EXISTS '.$testName,'USE '.$testName.';'],$schema);
    $pdo->exec($schema);
    query("INSERT INTO taikhoan(TenDangNhap,Email,MatKhau,VaiTro,TrangThai) VALUES ('BackupTestAdmin','backup-test@example.invalid',?,'QuanTriVien','HoatDong')",[password_hash('BackupTestPass123!',PASSWORD_DEFAULT)]);
    $actor=['MaTaiKhoan'=>(int)$pdo->lastInsertId(),'TenDangNhap'=>'BackupTestAdmin','VaiTro'=>'QuanTriVien'];
    query("INSERT INTO phim(TenPhim,ThoiLuong,TrangThai) VALUES ('Backup Test Movie',120,'DangChieu')");$movie=$pdo->lastInsertId();
    query("INSERT INTO phongchieu(TenPhong,LoaiPhong,TrangThai) VALUES ('Backup Test Room','2D','HoatDong')");$room=$pdo->lastInsertId();
    query("INSERT INTO ghe(MaPhong,HangGhe,SoGhe,LoaiGhe,TrangThai) VALUES (?,'A',1,'Thuong','SuDung')",[$room]);$seat=$pdo->lastInsertId();
    query("INSERT INTO suatchieu(MaPhim,MaPhong,ThoiGianBatDau,ThoiGianKetThuc,GiaVe,TrangThai) VALUES (?,?,'2099-12-01 19:00:00','2099-12-01 21:00:00',100000,'MoBan')",[$movie,$room]);$show=$pdo->lastInsertId();
    query("INSERT INTO ve(MaSuatChieu,MaGhe,MaKhachHang,GiaVe,TrangThai) VALUES (?,?,?,100000,'DaThanhToan')",[$show,$seat,$actor['MaTaiKhoan']]);$ticket=$pdo->lastInsertId();
    query("INSERT INTO thanhtoan(MaVe,SoTien,PhuongThuc,TrangThai) VALUES (?,135000,'ChuyenKhoan','ThanhCong')",[$ticket]);
    query('INSERT INTO donhang(MaVe,TienBongNuoc,TongTien) VALUES (?,35000,135000)',[$ticket]);
    query("INSERT INTO donhang_sanpham(MaVe,MaSanPham,TenSanPham,DonGia,SoLuong) VALUES (?,1,'Bỏng ngọt vừa',35000,1)",[$ticket]);
    $name=createBackup($actor);
    $payload=validateSnapshot(file_get_contents(backupFilePath($name)));
    verifyBackupTest(!isset($payload['tables']['nhatky']),'Audit history must be separate.');
    verifyBackupTest(count($payload['tables']['ve'])===1,'Ticket not backed up.');
    verifyBackupTest(count($payload['tables']['donhang_sanpham'])===1,'Order item not backed up.');
    rejectsBackupTest(fn()=>validateSnapshot('DROP TABLE taikhoan;'));
    $file=json_decode(file_get_contents(backupFilePath($name)),true);$file['sha256']=str_repeat('0',64);
    rejectsBackupTest(fn()=>validateSnapshot(json_encode($file)));
    $bad=$payload['tables'];unset($bad['sanpham'][0]['Gia']);
    rejectsBackupTest(fn()=>validateSnapshot(encodeSnapshot($bad)));
    $bad=$payload['tables'];$bad['taikhoan'][0]['VaiTro']='KhachHang';
    rejectsBackupTest(fn()=>validateSnapshot(encodeSnapshot($bad)));
    rejectsBackupTest(fn()=>backupFilePath('../config.local.php'));
    rejectsBackupTest(fn()=>createBackup(['VaiTro'=>'NhanVien']));
    rejectsBackupTest(fn()=>restoreSnapshot($payload,['VaiTro'=>'KhachHang']));
    query("UPDATE sanpham SET TenSanPham='Changed before restore' WHERE MaSanPham=1");
    $logCount=(int)query('SELECT COUNT(*) FROM nhatky')->fetchColumn();
    $safety=restoreSnapshot($payload,$actor);
    verifyBackupTest(query('SELECT TenSanPham FROM sanpham WHERE MaSanPham=1')->fetchColumn()===$payload['tables']['sanpham'][0]['TenSanPham'],'Product was not restored.');
    verifyBackupTest((int)query('SELECT COUNT(*) FROM ve')->fetchColumn()===1,'Ticket restore failed.');
    verifyBackupTest((int)query('SELECT COUNT(*) FROM donhang_sanpham')->fetchColumn()===1,'Order restore failed.');
    verifyBackupTest((int)query('SELECT COUNT(*) FROM nhatky')->fetchColumn()===$logCount+1,'Audit history was not preserved.');
    $safetyData=validateSnapshot(file_get_contents(backupFilePath($safety)));
    verifyBackupTest($safetyData['tables']['sanpham'][0]['TenSanPham']==='Changed before restore','Safety snapshot was not captured before replacement.');
    $epoch=query("SELECT NoiDung FROM caidatgiaodien WHERE MaCaiDat='system_auth_version'")->fetchColumn();
    verifyBackupTest(is_string($epoch) && strlen($epoch)===64,'Session generation was not rotated.');
    // An FK failure must roll back every prior DELETE/INSERT, while keeping its safety file.
    query("UPDATE sanpham SET TenSanPham='Keep on failed restore' WHERE MaSanPham=1");
    $bad=$payload;$bad['tables']['donhang_sanpham'][0]['MaSanPham']=999999;
    rejectsBackupTest(fn()=>restoreSnapshot($bad,$actor));
    verifyBackupTest(query('SELECT TenSanPham FROM sanpham WHERE MaSanPham=1')->fetchColumn()==='Keep on failed restore','Failed restore changed data.');
    verifyBackupTest(query("SELECT NoiDung FROM caidatgiaodien WHERE MaCaiDat='system_auth_version'")->fetchColumn()===$epoch,'Failed restore invalidated sessions.');
    verifyBackupTest((int)query('SELECT COUNT(*) FROM ve')->fetchColumn()===1,'Failed restore deleted tickets.');
    // Data resembling SQL is inserted as text, never executed.
    $literal="'); DROP TABLE taikhoan; --";
    $data=$payload['tables'];$data['sanpham'][0]['TenSanPham']=$literal;
    restoreSnapshot(validateSnapshot(encodeSnapshot($data)),$actor);
    verifyBackupTest(query('SELECT TenSanPham FROM sanpham WHERE MaSanPham=1')->fetchColumn()===$literal,'Product text was altered.');
    verifyBackupTest((int)query('SELECT COUNT(*) FROM taikhoan')->fetchColumn()===1,'Backup text was executed.');
    session_save_path($tempRoot);session_start();
    $_SESSION=['uid'=>$actor['MaTaiKhoan'],'csrf'=>'old-csrf','auth_version'=>'old-version'];
    refreshSessionVersion('old-version');
    verifyBackupTest(isset($_SESSION['uid']),'Valid session was invalidated.');
    refreshSessionVersion('restored-version');
    verifyBackupTest(!isset($_SESSION['uid']) && $_SESSION['csrf']!=='old-csrf' && $_SESSION['auth_version']==='restored-version','Restored data did not invalidate the old login.');
    session_destroy();
    echo "PASS: isolated backup/restore, safety snapshot, FK rollback, checksum/schema/admin validation, audit preservation and old-session invalidation\n";
} finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
    releaseDatabaseGate();
    if ($created && preg_match('/^cinema_restore_test_[a-f0-9]{12}$/D',$testName)) $pdo->exec('DROP DATABASE `'.$testName.'`');
    if (is_dir($tempRoot.'/backups')) {
        foreach (glob($tempRoot.'/backups/*')?:[] as $file) if (is_file($file)) unlink($file);
        if (is_file($tempRoot.'/backups/.htaccess')) unlink($tempRoot.'/backups/.htaccess');
        if (is_file($tempRoot.'/backups/.database.lock')) unlink($tempRoot.'/backups/.database.lock');
        rmdir($tempRoot.'/backups');
    }
    if (is_dir($tempRoot)) rmdir($tempRoot);
}

-- Migration: TenDangNhap + xóa 4 cột HoTen, SoDienThoai, TelegramChatID, Device
-- Chạy trong phpMyAdmin > tab SQL, hoặc: mysql -u root QuanLyRapPhim < migration_tendangnhap.sql
USE QuanLyRapPhim;

-- Thêm TenDangNhap nếu chưa có
ALTER TABLE taikhoan ADD COLUMN IF NOT EXISTS TenDangNhap VARCHAR(100) NULL UNIQUE;

-- Thêm TelegramChatID và Device (cho bản cũ chưa có)
ALTER TABLE taikhoan ADD COLUMN IF NOT EXISTS TelegramChatID VARCHAR(50) NULL DEFAULT NULL AFTER SoDienThoai;
ALTER TABLE taikhoan ADD COLUMN IF NOT EXISTS Device VARCHAR(255) NULL DEFAULT NULL AFTER TelegramChatID;

-- Sao chép email sang tên đăng nhập cho tài khoản cũ
UPDATE taikhoan SET TenDangNhap = Email WHERE TenDangNhap IS NULL;

-- Ép NOT NULL
ALTER TABLE taikhoan MODIFY COLUMN TenDangNhap VARCHAR(100) NOT NULL;

-- Xóa 4 cột cũ
ALTER TABLE taikhoan DROP COLUMN HoTen;
ALTER TABLE taikhoan DROP COLUMN SoDienThoai;
ALTER TABLE taikhoan DROP COLUMN TelegramChatID;
ALTER TABLE taikhoan DROP COLUMN Device;

-- Xóa MaVaiTro nếu bản cũ vẫn còn (GENERATED STORED column)
SET @sql := (
    SELECT IF(
        COUNT(*) > 0,
        CONCAT('ALTER TABLE taikhoan DROP COLUMN MaVaiTro'),
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'QuanLyRapPhim' AND TABLE_NAME = 'taikhoan' AND COLUMN_NAME = 'MaVaiTro'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

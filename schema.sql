-- Schema QuanLyRapPhim — khớp với code PHP hiện tại.
-- Cách dùng: mở phpMyAdmin > Import > chọn file này, hoặc:
--   mysql -u root < schema.sql
-- Lưu ý: KHÔNG có DROP DATABASE/TABLE để tránh mất dữ liệu đang có.
-- Muốn tạo lại từ đầu trên máy trống thì xóa database QuanLyRapPhim rồi import lại.

CREATE DATABASE IF NOT EXISTS QuanLyRapPhim
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE QuanLyRapPhim;

SET NAMES utf8mb4;

-- 1) Tài khoản: khách hàng, nhân viên, quản trị viên
CREATE TABLE IF NOT EXISTS taikhoan (
    MaTaiKhoan    INT AUTO_INCREMENT PRIMARY KEY,
    TenDangNhap   VARCHAR(100) NOT NULL UNIQUE,
    Email         VARCHAR(100) NOT NULL UNIQUE,
    MatKhau       VARCHAR(255) NOT NULL,
    VaiTro        VARCHAR(20) NOT NULL DEFAULT 'KhachHang'
        COMMENT 'KhachHang, NhanVien, QuanTriVien',
    TrangThai     VARCHAR(20) NOT NULL DEFAULT 'HoatDong'
        COMMENT 'HoatDong, BiKhoa',
    NgayTao       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Thể loại phim
CREATE TABLE IF NOT EXISTS theloai (
    MaTheLoai  INT AUTO_INCREMENT PRIMARY KEY,
    TenTheLoai VARCHAR(100) NOT NULL UNIQUE,
    MoTa       TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) phim
CREATE TABLE IF NOT EXISTS phim (
    MaPhim         INT AUTO_INCREMENT PRIMARY KEY,
    TenPhim        VARCHAR(100) NOT NULL,
    MoTa           TEXT NULL,
    AnhPoster      VARCHAR(500) NULL,
    ThoiLuong      INT NOT NULL COMMENT 'phút',
    NgayKhoiChieu  DATE NULL,
    NgayKetThuc    DATE NULL,
    TrangThai      VARCHAR(20) NOT NULL DEFAULT 'SapChieu'
        COMMENT 'SapChieu, DangChieu, NgungChieu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) phim - Thể loại (nhiều-nhiều)
CREATE TABLE IF NOT EXISTS phim_theloai (
    MaPhim    INT NOT NULL,
    MaTheLoai INT NOT NULL,
    PRIMARY KEY (MaPhim, MaTheLoai),
    CONSTRAINT fk_ptl_phim    FOREIGN KEY (MaPhim)    REFERENCES phim(MaPhim)       ON DELETE CASCADE,
    CONSTRAINT fk_ptl_theloai FOREIGN KEY (MaTheLoai) REFERENCES theloai(MaTheLoai) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Phòng chiếu
CREATE TABLE IF NOT EXISTS phongchieu (
    MaPhong   INT AUTO_INCREMENT PRIMARY KEY,
    TenPhong  VARCHAR(50) NOT NULL UNIQUE,
    LoaiPhong VARCHAR(30) NOT NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'HoatDong'
        COMMENT 'HoatDong, BaoTri, NgungHoatDong'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) Ghế trong phòng
CREATE TABLE IF NOT EXISTS ghe (
    MaGhe     INT AUTO_INCREMENT PRIMARY KEY,
    MaPhong   INT NOT NULL,
    HangGhe   CHAR(1) NOT NULL COMMENT 'A-Z',
    SoGhe     INT NOT NULL,
    LoaiGhe   VARCHAR(20) NOT NULL DEFAULT 'Thuong' COMMENT 'Thuong, VIP',
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'SuDung' COMMENT 'SuDung, BaoTri',
    UNIQUE KEY uq_ghe_vitri (MaPhong, HangGhe, SoGhe),
    CONSTRAINT fk_ghe_phong FOREIGN KEY (MaPhong) REFERENCES phongchieu(MaPhong) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7) Suất chiếu
CREATE TABLE IF NOT EXISTS suatchieu (
    MaSuatChieu    INT AUTO_INCREMENT PRIMARY KEY,
    MaPhim         INT NOT NULL,
    MaPhong        INT NOT NULL,
    ThoiGianBatDau DATETIME NOT NULL,
    ThoiGianKetThuc DATETIME NOT NULL,
    GiaVe          DECIMAL(10,2) NOT NULL,
    TrangThai      VARCHAR(20) NOT NULL DEFAULT 'MoBan'
        COMMENT 'MoBan, DongBan, DaHuy',
    CONSTRAINT fk_sc_phim  FOREIGN KEY (MaPhim)  REFERENCES phim(MaPhim)       ON DELETE RESTRICT,
    CONSTRAINT fk_sc_phong FOREIGN KEY (MaPhong) REFERENCES phongchieu(MaPhong) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8) Vé. UNIQUE(MaSuatChieu, MaGhe) là lớp chặn cuối chống bán trùng ghế.
CREATE TABLE IF NOT EXISTS ve (
    MaVe         INT AUTO_INCREMENT PRIMARY KEY,
    MaSuatChieu  INT NOT NULL,
    MaGhe        INT NOT NULL,
    MaKhachHang  INT NULL COMMENT 'NULL = khách vãng lai',
    MaNhanVien   INT NULL COMMENT 'NULL = khách tự đặt',
    TenNguoiMua VARCHAR(100) NULL,
    SoDienThoaiNguoiMua VARCHAR(30) NULL,
    GiaVe        DECIMAL(10,2) NOT NULL,
    TrangThai    VARCHAR(20) NOT NULL DEFAULT 'ChoThanhToan'
        COMMENT 'ChoThanhToan, DaThanhToan, DaSuDung',
    ThoiGianDat  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    HetHanLuc DATETIME NULL,
    MaSoatVe VARCHAR(35) NULL,
    SoatVeLuc DATETIME NULL,
    MaNguoiSoat INT NULL,
    UNIQUE KEY uq_ve_masoat (MaSoatVe),
    UNIQUE KEY uq_ve_ghe (MaSuatChieu, MaGhe),
    CONSTRAINT fk_ve_suat  FOREIGN KEY (MaSuatChieu) REFERENCES suatchieu(MaSuatChieu) ON DELETE RESTRICT,
    CONSTRAINT fk_ve_ghe   FOREIGN KEY (MaGhe)       REFERENCES ghe(MaGhe)             ON DELETE RESTRICT,
    CONSTRAINT fk_ve_khach FOREIGN KEY (MaKhachHang) REFERENCES taikhoan(MaTaiKhoan)   ON DELETE RESTRICT,
    CONSTRAINT fk_ve_nv    FOREIGN KEY (MaNhanVien)  REFERENCES taikhoan(MaTaiKhoan)   ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9) Thanh toán. MaVe UNIQUE để "ON DUPLICATE KEY UPDATE" lưu kết quả gần nhất.
CREATE TABLE IF NOT EXISTS thanhtoan (
    MaThanhToan       INT AUTO_INCREMENT PRIMARY KEY,
    MaVe              INT NOT NULL UNIQUE,
    SoTien            DECIMAL(10,2) NOT NULL,
    PhuongThuc        VARCHAR(20) NOT NULL COMMENT 'TienMat, ChuyenKhoan',
    TrangThai         VARCHAR(20) NOT NULL COMMENT 'ThanhCong, ThatBai',
    ThoiGianThanhToan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tt_ve FOREIGN KEY (MaVe) REFERENCES ve(MaVe) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS caidatgiaodien (
    MaCaiDat VARCHAR(50) PRIMARY KEY,
    NoiDung TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS danhgia (
    MaDanhGia INT AUTO_INCREMENT PRIMARY KEY,
    MaPhim INT NOT NULL,
    MaTaiKhoan INT NOT NULL,
    Diem TINYINT UNSIGNED NOT NULL CHECK (Diem BETWEEN 1 AND 5),
    NoiDung TEXT NULL,
    NgayTao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_danhgia_phim_taikhoan (MaPhim,MaTaiKhoan),
    CONSTRAINT fk_danhgia_phim FOREIGN KEY (MaPhim) REFERENCES phim(MaPhim) ON DELETE CASCADE,
    CONSTRAINT fk_danhgia_taikhoan FOREIGN KEY (MaTaiKhoan) REFERENCES taikhoan(MaTaiKhoan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE ve ADD INDEX IF NOT EXISTS idx_ve_khach_ngay (MaKhachHang,ThoiGianDat,MaVe);
ALTER TABLE ve ADD INDEX IF NOT EXISTS idx_ve_han_giu (TrangThai,HetHanLuc,MaSuatChieu);
ALTER TABLE suatchieu ADD INDEX IF NOT EXISTS idx_suat_phong_gio (MaPhong,ThoiGianBatDau,ThoiGianKetThuc);
ALTER TABLE suatchieu ADD INDEX IF NOT EXISTS idx_suat_ban_gio (TrangThai,ThoiGianBatDau,MaPhim);
ALTER TABLE thanhtoan ADD INDEX IF NOT EXISTS idx_thanhtoan_trangthai_ngay (TrangThai,ThoiGianThanhToan,MaVe);
ALTER TABLE taikhoan ADD INDEX IF NOT EXISTS idx_taikhoan_vaitro_trangthai (VaiTro,TrangThai,TenDangNhap);
ALTER TABLE danhgia ADD INDEX IF NOT EXISTS idx_danhgia_phim_ngay (MaPhim,NgayCapNhat,MaDanhGia);

-- Orders, concessions and coupons
CREATE TABLE IF NOT EXISTS sanpham (
    MaSanPham INT AUTO_INCREMENT PRIMARY KEY,
    TenSanPham VARCHAR(100) NOT NULL,
    Loai VARCHAR(10) NOT NULL DEFAULT 'Bong',
    MoTa VARCHAR(500) NULL,
    HinhAnh VARCHAR(500) NULL,
    Gia DECIMAL(10,2) NOT NULL,
    DangBan TINYINT UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS magiamgia (
    MaGiamGia INT AUTO_INCREMENT PRIMARY KEY,
    Ma VARCHAR(30) NOT NULL UNIQUE,
    Ten VARCHAR(100) NOT NULL,
    Kieu VARCHAR(10) NOT NULL DEFAULT 'PhanTram',
    GiaTri INT NOT NULL,
    GiamToiDa INT NOT NULL DEFAULT 0,
    DonToiThieu INT NOT NULL DEFAULT 0,
    PhamVi VARCHAR(10) NOT NULL DEFAULT 'TatCa',
    BatDau DATETIME NOT NULL,
    KetThuc DATETIME NOT NULL,
    TongLuot INT NOT NULL DEFAULT 100,
    MoiTaiKhoan INT NOT NULL DEFAULT 1,
    HoatDong TINYINT UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS donhang (
    MaVe INT PRIMARY KEY,
    MaGiamGia INT NULL,
    MaDaApDung VARCHAR(30) NULL,
    TienBongNuoc DECIMAL(10,2) NOT NULL DEFAULT 0,
    TienGiam DECIMAL(10,2) NOT NULL DEFAULT 0,
    TongTien DECIMAL(10,2) NOT NULL,
    GiaoDoLuc DATETIME NULL,
    MaNguoiGiao INT NULL,
    CONSTRAINT fk_dh_ve FOREIGN KEY (MaVe) REFERENCES ve(MaVe) ON DELETE CASCADE,
    CONSTRAINT fk_dh_mgg FOREIGN KEY (MaGiamGia) REFERENCES magiamgia(MaGiamGia) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS donhang_sanpham (
    MaVe INT NOT NULL,
    MaSanPham INT NOT NULL,
    TenSanPham VARCHAR(100) NOT NULL,
    DonGia DECIMAL(10,2) NOT NULL,
    SoLuong INT NOT NULL,
    PRIMARY KEY (MaVe,MaSanPham),
    CONSTRAINT fk_dhsp_dh FOREIGN KEY (MaVe) REFERENCES donhang(MaVe) ON DELETE CASCADE,
    CONSTRAINT fk_dhsp_sp FOREIGN KEY (MaSanPham) REFERENCES sanpham(MaSanPham) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Demo catalog: populate only an empty catalog; never overwrite existing items.
INSERT INTO sanpham (TenSanPham,Loai,MoTa,Gia,DangBan)
SELECT demo.TenSanPham,demo.Loai,demo.MoTa,demo.Gia,1
FROM (
    SELECT 'Bỏng ngọt vừa' AS TenSanPham,'Bong' AS Loai,'Một phần bỏng ngọt cỡ vừa.' AS MoTa,35000 AS Gia
    UNION ALL SELECT 'Bỏng caramel lớn','Bong','Một phần bỏng caramel cỡ lớn.',55000
    UNION ALL SELECT 'Nước ngọt vừa','Nuoc','Một ly nước ngọt cỡ vừa.',25000
    UNION ALL SELECT 'Nước suối','Nuoc','Một chai nước suối 500 ml.',15000
    UNION ALL SELECT 'Combo một người','Combo','Một bỏng ngọt vừa và một nước ngọt vừa.',55000
    UNION ALL SELECT 'Combo hai người','Combo','Một bỏng caramel lớn và hai nước ngọt vừa.',95000
) AS demo
WHERE NOT EXISTS (SELECT 1 FROM sanpham);

CREATE TABLE IF NOT EXISTS nhatky (
    MaNhatKy INT AUTO_INCREMENT PRIMARY KEY,
    MaTaiKhoan INT NULL,
    TenTaiKhoan VARCHAR(100) NOT NULL,
    VaiTro VARCHAR(20) NOT NULL,
    HanhDong VARCHAR(40) NOT NULL,
    DoiTuong VARCHAR(40) NOT NULL,
    MaDoiTuong VARCHAR(100) NULL,
    MoTa VARCHAR(500) NOT NULL,
    ThoiGian DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_nhatky_thoigian (ThoiGian,MaNhatKy)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tintuc (
    MaTinTuc INT AUTO_INCREMENT PRIMARY KEY,
    TieuDe VARCHAR(200) NOT NULL,
    NoiDung TEXT NOT NULL,
    AnhDaiDien VARCHAR(500) NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'Nhap',
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

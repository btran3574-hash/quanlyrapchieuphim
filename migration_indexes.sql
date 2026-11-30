ALTER TABLE ve ADD INDEX IF NOT EXISTS idx_ve_khach_ngay (MaKhachHang,ThoiGianDat,MaVe);
ALTER TABLE ve ADD INDEX IF NOT EXISTS idx_ve_han_giu (TrangThai,HetHanLuc,MaSuatChieu);
ALTER TABLE suatchieu ADD INDEX IF NOT EXISTS idx_suat_phong_gio (MaPhong,ThoiGianBatDau,ThoiGianKetThuc);
ALTER TABLE suatchieu ADD INDEX IF NOT EXISTS idx_suat_ban_gio (TrangThai,ThoiGianBatDau,MaPhim);
ALTER TABLE thanhtoan ADD INDEX IF NOT EXISTS idx_thanhtoan_trangthai_ngay (TrangThai,ThoiGianThanhToan,MaVe);
ALTER TABLE taikhoan ADD INDEX IF NOT EXISTS idx_taikhoan_vaitro_trangthai (VaiTro,TrangThai,TenDangNhap);
ALTER TABLE danhgia ADD INDEX IF NOT EXISTS idx_danhgia_phim_ngay (MaPhim,NgayCapNhat,MaDanhGia);

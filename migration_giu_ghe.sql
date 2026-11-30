ALTER TABLE ve ADD COLUMN IF NOT EXISTS HetHanLuc DATETIME NULL;
UPDATE ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu
SET v.HetHanLuc=LEAST(DATE_ADD(v.ThoiGianDat,INTERVAL 10 MINUTE),s.ThoiGianBatDau)
WHERE v.TrangThai='ChoThanhToan' AND v.HetHanLuc IS NULL;

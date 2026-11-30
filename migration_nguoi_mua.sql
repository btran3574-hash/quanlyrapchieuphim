-- MariaDB: add optional buyer details without changing existing bookings.
ALTER TABLE ve
    ADD COLUMN IF NOT EXISTS TenNguoiMua VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS SoDienThoaiNguoiMua VARCHAR(30) NULL;

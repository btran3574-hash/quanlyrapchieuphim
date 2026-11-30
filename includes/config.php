<?php
return [
 'timezone'=>'Asia/Ho_Chi_Minh', 'sql_timezone'=>'+07:00', 'reservation_minutes'=>10,
 'pagination'=>['admin'=>20,'public'=>24],
 'password'=>['min_chars'=>8,'max_bytes'=>72],
 'roles'=>['KhachHang','NhanVien','QuanTriVien'],
 'statuses'=>['account'=>['HoatDong','BiKhoa'],'movie'=>['SapChieu','DangChieu','NgungChieu'],'room'=>['HoatDong','BaoTri','NgungHoatDong'],'seat'=>['SuDung','BaoTri'],'seat_type'=>['Thuong','VIP'],'show'=>['MoBan','DongBan','DaHuy'],'ticket'=>['ChoThanhToan','DaThanhToan','DaSuDung'],'payment'=>['ThanhCong','ThatBai']],
 'labels'=>['KhachHang'=>'Khách hàng','NhanVien'=>'Nhân viên','QuanTriVien'=>'Quản trị viên',
        'HoatDong'=>'Hoạt động','BiKhoa'=>'Bị khóa','SapChieu'=>'Sắp chiếu','DangChieu'=>'Đang chiếu',
        'NgungChieu'=>'Ngừng chiếu','BaoTri'=>'Bảo trì','NgungHoatDong'=>'Ngừng hoạt động','SuDung'=>'Sử dụng',
        'Thuong'=>'Thường','VIP'=>'VIP','MoBan'=>'Mở bán','DongBan'=>'Đóng bán','DaHuy'=>'Đã hủy',
        'ChoThanhToan'=>'Chờ thanh toán','DaThanhToan'=>'Đã thanh toán','DaSuDung'=>'Đã sử dụng',
        'ThanhCong'=>'Thành công','ThatBai'=>'Thất bại','TienMat'=>'Tiền mặt','ChuyenKhoan'=>'Chuyển khoản mô phỏng'],
 'badges'=>[
        'DangChieu'=>'ok','SapChieu'=>'warn','NgungChieu'=>'bad','MoBan'=>'ok','DongBan'=>'info','DaHuy'=>'bad',
        'ChoThanhToan'=>'warn','DaThanhToan'=>'ok','DaSuDung'=>'info',
        'HoatDong'=>'ok','BaoTri'=>'warn','NgungHoatDong'=>'bad','SuDung'=>'ok','BiKhoa'=>'bad',
        'KhachHang'=>'info','NhanVien'=>'purple','QuanTriVien'=>'gold',
        'ThanhCong'=>'ok','ThatBai'=>'bad','TienMat'=>'teal','ChuyenKhoan'=>'info',
        'Thuong'=>'info','VIP'=>'gold',
    ],
];

# Website quản lý vé xem phim

Chạy bằng PHP 8.0+, MariaDB, Apache trong XAMPP. Database mặc định: `QuanLyRapPhim`. Cấu trúc hiện tại nằm trong `schema.sql`.

## Chạy lần đầu

1. Bật Apache và MySQL trong XAMPP.
2. Máy mới: import `schema.sql` trong phpMyAdmin, sao chép `config.example.php` thành `config.local.php` và điền kết nối. Database đã có dữ liệu: chạy `C:\xampp\php\php.exe bin\migrate.php` để cập nhật. Mở `http://localhost:8080/Quanlyrapchieuphim/` (đổi cổng theo cấu hình Apache).
3. Chọn **Khởi tạo quản trị viên đầu tiên**, tự nhập email và mật khẩu. Không có mật khẩu mặc định. Trang khởi tạo chỉ dùng trên localhost và tự khóa khi đã có quản trị viên.
4. Đăng nhập tài khoản vừa tạo. Vào **Tài khoản** để thêm nhân viên. Khách hàng có thể tự đăng ký; đăng ký công khai luôn tạo vai trò KhachHang.
5. Tạo **Thể loại → Phim → Phòng → Ghế → Suất chiếu**. Chọn ngày trong tương lai, giờ kết thúc đủ thời lượng phim, không trùng lịch trong cùng phòng. Phòng phải hoạt động, ghế phải sử dụng, suất phải mở bán.
6. Quản trị thêm/sửa sản phẩm tại **Bỏng nước & combo**, tạo ưu đãi tại **Mã giảm giá**. Danh mục trống được bổ sung sáu món demo khi chạy migration.
7. Khách chọn giờ chiếu, chọn ghế, thêm bỏng nước và mã giảm giá, cập nhật đơn rồi thanh toán mô phỏng. Mỗi đơn hiện có một vé/ghế và các món đi kèm. Vé được lưu trong **Vé của tôi**.
8. Nhân viên dùng **Kiểm vé vào rạp** để quét QR hoặc nhập mã, xem thông tin rồi xác nhận vào rạp. Trong chi tiết vé, xác nhận giao bỏng nước tại quầy. Hai thao tác này độc lập và đều chặn thực hiện lần hai.
9. Trong **Cài đặt → Sao lưu & khôi phục**, tạo/tải file JSON, chọn file để xem trước và kiểm tra số bản ghi. Chỉ khi nhập `KHOI PHUC` và bấm xác nhận, dữ liệu mới được thay thế. File SQL xuất từ phpMyAdmin không dùng cho chức năng này.
10. Xem **Cài đặt → Nhật ký thao tác** để tìm theo người, nội dung, thao tác và khoảng ngày.

## Phân quyền

| Chức năng | Khách hàng | Nhân viên | Quản trị viên |
|---|---|---|---|
| Xem phim/lịch chiếu | Có | Có | Có |
| Đặt vé | Cho chính mình | Bán cho khách/vãng lai | Có |
| Xem vé/thanh toán/hủy vé chưa trả tiền | Vé của mình | Tất cả vé | Tất cả vé |
| Tiền mặt mô phỏng | Không | Có | Có |
| Chuyển khoản mô phỏng | Có | Có | Có |
| Soát vé | Không | Có | Có |
| Quản lý phim, thể loại, phòng, ghế, suất chiếu | Không | Không | Có |
| Quản lý tài khoản, thống kê | Không | Không | Có |
| Quản lý sản phẩm, mã giảm giá và giao diện | Không | Không | Có |
| Xác nhận giao bỏng nước | Không | Có | Có |
| Sao lưu, khôi phục và xem nhật ký | Không | Không | Có |
| Sửa hồ sơ, đổi mật khẩu | Của mình | Của mình | Của mình |

## Các quy tắc cần trình bày khi thi

- `app.php`: phiên đăng nhập, kiểm tra vai trò từ database mỗi request, CSRF, escape HTML và hàm chạy prepared statement.
- Mật khẩu lưu bằng `password_hash`, đối chiếu bằng `password_verify`.
- `catalog.php` + `admin_catalog.php`: các form CRUD dùng chung; tên bảng/cột lấy từ danh sách cố định trong code. Các file `phim.php`, `theloai.php`, `phong.php`, `ghe.php` chọn loại dữ liệu.
- `suatchieu.php`: khóa bản ghi phòng trong transaction trước khi kiểm tra khoảng thời gian giao nhau: bắt đầu cũ < kết thúc mới và kết thúc cũ > bắt đầu mới. Suất đã có vé chỉ được đổi Mở bán/Đóng bán.
- `services/ticket_service.php`: transaction, `SELECT ... FOR UPDATE`, kiểm tra ghế đúng phòng, trạng thái và thời gian. `UNIQUE(MaSuatChieu,MaGhe)` ngăn bán trùng ở database. Giá vé luôn lấy từ suất chiếu, không lấy giá từ biểu mẫu.
- `services/order_service.php`: lưu tên/giá món trong đơn, kiểm tra mã giảm giá và tính lại điều kiện khi thanh toán. `includes/money.php` tính bằng số nguyên theo đơn vị 0,01 để giữ chính xác giá DECIMAL, không cắt phần thập phân.
- `admin_commerce.php`: xử lý chung thêm/sửa/xóa/ngừng bán cho sản phẩm và mã giảm giá. Các đường dẫn `sanpham.php`, `khuyenmai.php` vẫn giữ nguyên.
- `services/audit_service.php`: ghi nhật ký thành công cùng transaction với thay đổi dữ liệu. Lưu tên người thực hiện, thời gian, thao tác và đối tượng; không lưu mật khẩu, token hay toàn bộ biểu mẫu.
- Sao lưu tối đa 20 MB / 100.000 bản ghi, gồm dữ liệu kinh doanh và cài đặt. Không gồm file ảnh; khi chuyển máy, sao chép thêm thư mục `images`.
- Khôi phục kiểm tra định dạng/cấu trúc/mã kiểm tra, yêu cầu có quản trị viên hoạt động, tự lưu một bản dự phòng và dùng transaction InnoDB để hoàn tác nếu lỗi. Không chạy lệnh SQL từ file tải lên. Các request của ứng dụng dùng khóa chia sẻ; khôi phục chờ request đang chạy kết thúc rồi lấy khóa độc quyền.
- Nhật ký và lịch sử migration không bị ghi đè khi khôi phục. Sau khi khôi phục thành công, mọi phiên đăng nhập cũ bị vô hiệu hóa; dùng tài khoản và mật khẩu có trong bản sao lưu để đăng nhập lại.
- Thư mục `backups` bị Apache chặn truy cập trực tiếp, được Git bỏ qua; tải các bản lưu qua trang quản trị. File tạm kiểm tra hết hạn sau 15 phút và được dọn khi kiểm tra file tiếp theo.
- Thanh toán thành công cập nhật cả bảng ThanhToan và Ve trong cùng transaction. Gửi lại yêu cầu không thu thêm lần nữa. Thanh toán thất bại có thể thử lại; bảng hiện tại lưu kết quả gần nhất của một vé, không phải lịch sử mọi lần thử.
- Khách chỉ xem và thao tác vé có MaKhachHang của mình. Nhân viên/quản trị viên được bán vé cho khách vãng lai qua MaNhanVien.
- Vé chưa thanh toán giữ ghế tối đa 10 phút và không quá giờ bắt đầu chiếu. Hết hạn hoặc hủy sẽ giải phóng ghế và xóa đơn chờ cùng món đi kèm. Lượt mã chỉ tính khi thanh toán thành công. Vé đã thanh toán không hủy/hoàn tiền trong phạm vi hiện tại.
- Dọn dữ liệu demo: quản trị viên có nút **Xóa** tại danh sách vé và có thể tích chọn nhiều vé trên trang. Trang xác nhận liệt kê thanh toán, đơn hàng, bỏng nước và đánh giá bị ảnh hưởng; nhập `XOA VE` mới thực hiện. Hệ thống sao lưu đầy đủ trước khi xóa và ghi nhật ký từng vé. Đây là xóa dữ liệu, không phải hoàn tiền. Nhân viên/khách không có quyền này. Phim và suất chiếu không bị xóa theo vé.
- Bản dự phòng trước xóa vé có nhãn **Trước xóa vé** tại **Cài đặt → Sao lưu & khôi phục**. Đánh giá được giữ nếu khách còn vé thanh toán hợp lệ khác cho cùng phim; chỉ xóa đánh giá khi không còn vé hợp lệ.
- Dọn toàn bộ một phim: **Phim → Gỡ phim → Xóa toàn bộ dữ liệu phim**, kiểm tra số liệu rồi nhập chính xác tên phim. Chức năng này xóa cả suất chiếu, vé đã/chưa thanh toán, thanh toán, đơn hàng, món đi kèm, đánh giá và liên kết thể loại. Không cần xóa lần lượt các mục. Nó cũng bỏ liên kết của phim trong banner/phim nổi bật, giữ dữ liệu dùng chung và ghi nhật ký.
- Bản dự phòng **Trước xóa phim** được lưu trước khi thực hiện; nếu có lỗi, transaction hoàn tác toàn bộ thay đổi. Bản sao lưu chứa toàn database, nên khôi phục sẽ đưa database về thời điểm sao lưu. File ảnh được giữ để phục vụ khôi phục. Đây là thao tác dọn dữ liệu, không phải hoàn tiền.
- Soát vé chỉ cho vé đã thanh toán, từ 30 phút trước giờ chiếu đến giờ kết thúc, không soát hai lần.
- Khóa ngoại chặn xóa dữ liệu đã được dùng. Xóa phim/thể loại chưa bị chặn sẽ xóa liên kết Phim_TheLoai theo CASCADE có sẵn.
- `dashboard.php`: thống kê theo khoảng ngày, chỉ tính thanh toán thành công, có tiền vé, bỏng nước và giảm giá. URL cũ `thongke.php` được Apache chuyển nội bộ sang dashboard.
- Không tự xóa database hoặc dữ liệu hiện có. Không tích hợp ngân hàng thật.

## Kiểm thử thủ công

1. Dùng các trình duyệt/phiên riêng cho ba vai trò. Khách/nhân viên nhập URL `taikhoan.php`, `phim.php`, `thongke.php` phải nhận lỗi 403.
2. Khách A đặt ghế A1. Khách B tải lại suất chiếu: A1 không chọn được. Hai người gửi cùng ghế cùng lúc chỉ một người thành công.
3. Khách B thử mở `chitietve.php?id=<vé của A>`: không xem được; gửi POST cũng không sửa được.
4. Thử thanh toán thất bại rồi thành công. Vé chuyển Chờ thanh toán → Đã thanh toán; thống kê chỉ cộng một lần.
5. Nhân viên bán vé vãng lai, thanh toán tiền mặt mô phỏng, soát vé đúng khoảng thời gian. Không soát vé chưa thanh toán/đã sử dụng.
6. Thử lịch chiếu trùng phòng, ghế trùng vị trí, tên phim/email trùng, xóa dữ liệu đã có vé: nhận thông báo lỗi.

## Cấu hình và Git

- `config.local.php` chứa cấu hình máy và mật khẩu, được `.gitignore` bỏ qua. Không sửa mật khẩu thật vào `config.example.php`.
- Khi chuyển sang máy khác, sao chép `config.example.php` thành `config.local.php`, điền kết nối và chuẩn bị database đúng cấu trúc.
- `.htaccess` chặn truy cập web tới file cấu hình, file nội bộ, thư mục `.git` và tài liệu. Chạy qua Apache/XAMPP.
- Lint: `Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }`.
- Kiểm thử tự động và cấu trúc thư mục: xem `tests/README.txt`. Kiểm tra database bằng `C:\xampp\php\php.exe bin\check_database.php`.
- Tác vụ giải phóng ghế: `bin/expire_reservations.php`; cài lịch chạy mỗi phút bằng `bin/install_cleanup_task.ps1`.
- Đây là phạm vi đồ án chạy localhost; chưa bao gồm quên mật khẩu qua email, thanh toán thật và hoàn tiền.

## Mã vai trò

Code và schema dùng trực tiếp `VaiTro`: `KhachHang`, `NhanVien`, `QuanTriVien`. Không cần thêm cột `MaVaiTro`. Các migration cũ mang tính chuyển đổi nằm trong `migrations/legacy` và không được tự chạy.

GÓC KỶ NIỆM — LARAVEL 13 + MYSQL (LARAGON)

Dự án đã chuyển sang Laravel: routes/web.php, app/Http/Controllers,
app/Models, resources/views (Blade), database/migrations.
Giữ database goc_ky_niem và dữ liệu/mật khẩu quản trị cũ.

CHẠY NHANH TRÊN MÁY NÀY
1. Bật MySQL trong Laragon.
2. Nhấp đúp CHAY-WEB.bat. Script sẽ kiểm tra database, chạy migration,
   khởi động Laravel ở cổng 8000 và mở trang mẫu thiệp.
3. Trang chủ: http://localhost:8000
   Mẫu thiệp: http://localhost:8000/templates
   Quản trị: http://localhost:8000/admin

CHẠY BẰNG TERMINAL
cd D:\code\Website_Goc_ky_niem\sinh-nhat
php artisan serve --host=127.0.0.1 --port=8000
Giữ terminal mở. Ctrl+C để dừng.
Nếu báo cổng đang được dùng, mở URL ở trên hoặc dùng --port=8001.

CÀI LẠI / CHUYỂN SANG MÁY KHÁC
- PHP >= 8.3, Composer, MySQL; bật pdo_mysql, mbstring, openssl, fileinfo, xml.
- composer install
- Copy .env.example thành .env; sửa DB_* theo MySQL của bạn.
- Tạo database goc_ky_niem (utf8mb4) nếu chưa có.
- php artisan key:generate
- php artisan migrate
- php artisan serve
Không cần npm hoặc chạy Vite: CSS/JS được phục vụ trực tiếp từ public.
Không tạo lại APP_KEY của một bản cài đang dùng trừ khi cần thiết.

DÙNG APACHE CỦA LARAGON
- Virtual host phải trỏ DocumentRoot vào thư mục public của dự án.
- Tham khảo laragon-vhost.conf.example; bật mod_rewrite và AllowOverride All.
- Sau khi cấu hình host sinh-nhat.test, sửa APP_URL=http://sinh-nhat.test
  trong .env và chạy php artisan optimize:clear.
- Chỉ URL cổng 8000 đã được khởi động sẵn; sinh-nhat.test cần cấu hình Apache/hosts.

CHỨC NĂNG
- Trang chủ chỉ hiện sinh nhật đúng hôm nay theo giờ Việt Nam.
- Qua ngày sẽ ẩn, kể cả truy cập bằng liên kết trực tiếp; trang mở lâu sẽ tự tải lại.
- Ngày 29/2 tính là 28/2 trong năm không nhuận.
- Nữ dùng hồng ngọc trai. Nam chọn xanh sapphire hoặc đỏ ruby.
- Thêm/sửa giới tính và màu thiệp trong quản trị; chưa chọn dùng xanh.
- Khách gửi lời chúc trong ngày sinh nhật; hiển thị công khai ngay, bảng lời chúc cập nhật mỗi 12 giây. Quản trị có thể ẩn lời chúc.
- Đăng nhập có giới hạn thử; biểu mẫu dùng CSRF/session của Laravel.
- CSV UTF-8: Họ tên, Đơn vị, Ngày, Tháng; dòng đầu là tiêu đề.
- Mẫu thiệp là minh họa; không tự thêm thành viên vào database.
- Quản trị được xem lịch sử trong Kho kỷ niệm.

KIỂM TRA VÀ NHẬT KÝ
php artisan test
php artisan route:list
php artisan migrate:status
Lỗi ứng dụng: storage/logs/laravel.log
Lỗi khởi động: data/laravel-error.log

SAO LƯU
data/before-laravel.sql: bản sao database trước khi chuyển.
data/legacy-php/: mã PHP cũ để đối chiếu, không dùng làm ứng dụng hiện tại.
Các migration nhận lại bảng có sẵn, không xóa dữ liệu cũ.
Khi triển khai công khai: webroot public, APP_DEBUG=false, HTTPS,
tài khoản MySQL riêng; không dùng artisan serve cho production.
Giao diện: thiệp ở đầu trang, nền đêm ánh sáng và hiệu ứng liên tục.
Nhấn Bật nhạc sinh nhật để nghe giai điệu lặp; trình duyệt cần thao tác đầu tiên để cho phép phát nhạc.

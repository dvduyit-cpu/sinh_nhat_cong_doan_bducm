# Cài dữ liệu lên hosting

Gói này chứa danh sách thành viên hiện có, cấu hình giao diện công khai và các ảnh đang được sử dụng. Đây là dữ liệu seed cho bản cài mới, không phải bản sao toàn bộ database: không có mật khẩu admin, thông tin Gmail, lời chúc cũ, mã xác thực hoặc lịch sử quà đã quay. Nếu cần chuyển nguyên trạng lượt quay và lịch sử, hãy dùng bản sao lưu database đầy đủ thay vì gói seed này.

Yêu cầu: PHP 8.3 trở lên, MySQL/MariaDB hỗ trợ utf8mb4; các extension PDO MySQL, mbstring, openssl, fileinfo, xml. Upload cả mã nguồn Laravel hiện tại; gói seed không thay thế mã nguồn. Thư mục website (DocumentRoot) trỏ vào `public`; cấp quyền ghi `storage`, `bootstrap/cache`, `public/uploads/design`.

Chọn **một** trong hai cách bên dưới.

## Cách 1 — Hosting có Terminal/SSH

1. Chép nội dung gói seed vào gốc dự án, giữ đúng các đường dẫn `database/`, `config/`, `public/`.
2. Tạo database và user trong bảng điều khiển hosting.
3. Dùng `.env.hosting.example` làm mẫu `.env`; thay `APP_URL`, `DB_*`. Đặt mật khẩu quản trị riêng trong `BIRTHDAY_ADMIN_PASSWORD` (12–100 ký tự). `SESSION_SECURE_COOKIE=true` dành cho website dùng HTTPS.
4. Với **bản cài mới và database trống**, chạy:

```sh
composer install --no-dev --optimize-autoloader
php artisan config:clear
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --class=HostingMembersSeeder --force
php artisan config:cache
php artisan view:cache
```

Seeder tạo cấu hình còn thiếu và thêm thành viên theo ID. Chạy lại không ghi đè mật khẩu, người dùng đã sửa hoặc khôi phục người đã xóa. Trước khi cache cấu hình, có thể xóa giá trị `BIRTHDAY_ADMIN_PASSWORD` sau khi seeder đã tạo mật khẩu thành công.

**Không chạy `migrate:fresh` trên database đang dùng.** Không tạo lại `APP_KEY` nếu đang chuyển nguyên trạng database có dữ liệu mã hóa; trường hợp đó giữ khóa của bản cũ.

Các lựa chọn khác:

```sh
# Chỉ cấu hình cơ bản, không thêm thành viên:
php artisan db:seed --class=HostingSeeder --force

# Dữ liệu minh họa, chỉ dùng khi chủ động muốn thêm người giả:
php artisan db:seed --class=HostingDemoSeeder --force
```

Không cần chạy seeder mẫu sau khi đã nhập danh sách thật.

## Cách 2 — Import SQL bằng phpMyAdmin

1. Tạo và chọn một database **trống** trên hosting.
2. Trong phpMyAdmin → **Import**, chọn `hosting-seed.sql`, định dạng SQL, mã hóa UTF-8.
3. Tệp SQL tạo các bảng đúng phiên bản hiện tại, đánh dấu migration đã có và thêm danh sách thành viên/giao diện. Tệp không có lệnh xóa bảng. Không dùng để cập nhật database đã có dữ liệu.
4. Upload mã nguồn website, các ảnh trong `public/` của gói, cấu hình `.env` theo mẫu với domain/database hosting và một `APP_KEY` riêng của bản cài mới.
5. Không có SSH thì có thể tạo khóa trên máy cục bộ bằng `php artisan key:generate --show`, rồi chép giá trị `base64:...` vào `APP_KEY` trong `.env` của hosting. Lệnh `--show` không đổi khóa của website cục bộ.
6. Không upload cache cấu hình cũ từ máy cục bộ (`bootstrap/cache/config.php`). Các thư mục cache/session cần có quyền ghi.
7. Mở `/admin` để tạo mật khẩu lần đầu **trước khi chia sẻ domain**. SQL không chứa mật khẩu dùng chung. Giá trị `BIRTHDAY_ADMIN_PASSWORD` chỉ được áp dụng khi chạy seeder PHP, không tự áp dụng qua import SQL.

## Sau khi cài

- Trang chủ chỉ hiển thị người có sinh nhật đúng hôm nay theo giờ Việt Nam; đây là hành vi bình thường.
- Vào `/admin` kiểm tra danh sách, email người nhận và giao diện.
- Vào `/admin/email` cấu hình lại Gmail gửi mã/kết quả. Không có mật khẩu Gmail trong gói.
- Giữ file JSON/SQL/ZIP ngoài `public`; chỉ tải SQL lên phpMyAdmin để import. Chúng chứa dữ liệu thành viên và không cần được truy cập qua website.
- Muốn xuất lại danh sách từ máy nguồn: `php scripts/export-hosting-seed.php`. Lệnh chỉ đọc database, không sửa dữ liệu nguồn. ZIP không bao gồm `.env` thật hoặc `APP_KEY`.
# Email sinh nhật tự động

## Kho quà và lượt bổ sung

Sau khi cập nhật mã nguồn, chạy `php artisan migrate --force` và `php artisan view:cache` trên hosting. Vào **Admin → Kho quà & cấp lượt** (`/admin/gift-inventory`) để thêm tên quà, nhập số lượng còn lại hoặc tắt một món quà. Ba món quà cũ được khởi tạo với số lượng 0; nhập tồn thực tế trước khi mở nhận quà. Lịch sử quà cũ được giữ lại, không tự trừ vào tồn mới nhập.

Mỗi lượt chọn đều giữa các loại quà đang bật và còn hàng, tự trừ một đơn vị. Không có quà thì không mất lượt. Tại cùng trang, tìm người nhận, chọn kỳ sinh nhật và nhập số lượt cấp thêm cùng lý do. Lượt bổ sung dùng được trong thiệp của kỳ đó, kể cả sau sinh nhật; người nhận tải lại thiệp nếu đang mở trang trước lúc được cấp. Mỗi lần nhận quà có lịch sử và trạng thái gửi email riêng.

Trong quản trị, cấu hình Gmail tại `/admin/email` và tải logo Công đoàn, logo Phân hiệu tại `/admin/design`. Tên đơn vị có thể sửa tại cùng trang giao diện.

Thêm cron chạy mỗi phút trên hosting (thay đường dẫn PHP và dự án theo máy chủ):

```cron
* * * * * cd /duong-dan/sinh-nhat && /usr/bin/php artisan schedule:run >> /duong-dan/sinh-nhat/storage/logs/scheduler.log 2>&1
```

Lịch gửi chạy lúc **07:00 giờ Việt Nam** mỗi ngày. Chỉ nhân sự đang hoạt động, có email hợp lệ và sinh nhật hôm nay được nhận thư. Ngày không có sinh nhật sẽ không gửi. Email đã gửi thành công được ghi nhận để tránh gửi lại khi chạy lại lệnh; lỗi SMTP được giữ lại để có thể thử lại. Nếu máy chủ dừng ngay sau khi SMTP nhận thư nhưng trước khi ghi nhận, lần thử lại có thể gửi trùng.

Kiểm tra lịch bằng `php artisan schedule:list`. Lệnh `php artisan birthdays:send-greetings` gửi thực tế cho sinh nhật hôm nay, chỉ chạy thủ công khi muốn gửi hoặc thử lại sau lỗi. Cần đặt `APP_URL` đúng tên miền để liên kết thiệp trong email hoạt động.

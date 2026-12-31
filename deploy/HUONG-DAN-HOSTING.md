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

Lịch gửi chạy lúc **07:00 giờ Việt Nam** mỗi ngày, gồm hai loại thư:

- Thiệp chúc mừng gửi riêng người sinh nhật hôm nay, kèm link mở thiệp cá nhân.
- Thông báo liệt kê sinh nhật hôm nay gửi riêng từng thành viên đang hoạt động, kèm link vào gửi lời chúc. Email trùng giữa các hồ sơ chỉ nhận một thông báo/ngày.

Chỉ thành viên đang hoạt động, chưa bị xóa và có email hợp lệ nhận thư. Ngày không có sinh nhật sẽ không gửi. Vào **Admin → Email sinh nhật tự động** (`/admin/birthday-mail`) để bật/tắt từng loại, sửa tiêu đề, nội dung, chữ ký, màu thiệp, nhãn nút và xem trước. Các biến: `{name}`, `{date}`; thông báo có thêm `{birthdays}`. Cài đặt lưu trong database của hosting, không được đồng bộ chỉ bằng đẩy commit.

Nhập **Địa chỉ website công khai** đúng cả thư mục con, ví dụ `http://103.124.95.145/~nhconvrx/public`, để link email hoạt động. Nếu chưa lưu mục này, hệ thống dùng `APP_URL`.

Email đã gửi thành công được ghi nhận để tránh gửi lại khi chạy lại lệnh; lỗi SMTP được giữ lại để có thể thử lại. Một địa chỉ gửi lỗi không ngăn thử gửi đến các địa chỉ còn lại. Nếu máy chủ dừng ngay sau khi SMTP nhận thư nhưng trước khi ghi nhận, lần thử lại có thể gửi trùng. Đảm bảo hạn mức SMTP đủ cho tổng số thành viên và kiểm tra nhật ký scheduler sau lần gửi đầu.

Kiểm tra lịch bằng `php artisan schedule:list`. Lệnh `php artisan birthdays:send-greetings` gửi thực tế cả hai loại đang bật, chỉ chạy thủ công khi muốn gửi hoặc thử lại sau lỗi. Xem trước mẫu trong admin không gửi email.

## Lưu PDF lời chúc cá nhân

Mở thiệp cá nhân và nhập mã qua email → chọn **In / Lưu lời chúc của bạn thành PDF** → **In / Lưu PDF**, chọn đích **Lưu dưới dạng PDF**. Bản in lấy toàn bộ lời chúc đã duyệt thuộc đúng người nhận và kỳ sinh nhật đang xem, bao gồm người gửi và ngày giờ; không lấy lời chúc người khác. Khung lưu PDF chung trên trang chủ đã được bỏ. Có thể trở lại từng năm trong thiệp để lưu riêng từng kỳ; đường dẫn xuất cũng yêu cầu phiên đã mở thiệp của chính người đó.

## Nhập thành viên từ Excel

Sau khi cập nhật mã nguồn, chạy `composer install --no-dev --optimize-autoloader` để cài thư viện Excel theo `composer.lock`. PHP cần có `zip`, `gd`, `mbstring`, `fileinfo`, `dom`, `xml`, `xmlreader`, `xmlwriter`; đặt `upload_max_filesize` ít nhất `5M`, `post_max_size` lớn hơn `5M`. Sau đó chạy `php artisan view:clear`.

Vào **Admin → Nhập danh sách**, tải `mau-thanh-vien.xlsx`, thay hai dòng minh họa bằng dữ liệu thật và tải lại. Hỗ trợ `.xlsx`, `.xls`, CSV UTF-8; tối đa 5 MB và 5.000 người. Excel chỉ đọc trang tính đầu tiên. Dòng tiêu đề hỗ trợ Họ tên, Đơn vị, Ngày, Tháng, Năm sinh, Email, Giới tính; có thể dùng cột Ngày sinh dạng dd/mm/yyyy hoặc ô ngày tháng Excel thay cho ngày/tháng/năm tách riêng. Đơn vị, Năm sinh, Email, Giới tính có thể để trống. Nếu dùng công thức, hãy sao chép và dán giá trị trước khi nhập.

Tệp được kiểm tra toàn bộ trước khi thêm. Lỗi hiển thị đúng dòng; không thêm một phần tệp. Dòng trùng họ tên, đơn vị, ngày và tháng sinh được bỏ qua, giữ nguyên thông tin đã lưu. Email được nhập để phục vụ gửi thư tự động nhưng thao tác nhập không tự gửi email. Tệp mẫu có thể tái tạo bằng `php scripts/build-member-template.php`.

## Tạo 3 người sinh nhật mẫu trong ngày chạy lệnh

```sh
php artisan db:seed --class=BirthdayTodayDemoSeeder --force
```

Lệnh thêm Nguyễn An (Mẫu), Trần Bình (Mẫu), Lê Chi (Mẫu) với ngày sinh là ngày chạy lệnh theo giờ Việt Nam. Chạy lại cùng ngày không tạo trùng và không khôi phục người đã xóa; dữ liệu người thật được giữ nguyên. Email mẫu để trống nên không gửi thư. Muốn mở thiệp của người mẫu, sửa email trong Admin → Thành viên thành email bạn kiểm soát. Xóa người mẫu trong admin sau khi thử xong. Không cần chạy lệnh gửi email toàn bộ để thử mẫu thư; dùng ô gửi thử trong Admin → Email sinh nhật tự động, chọn Cả hai.

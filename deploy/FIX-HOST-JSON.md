# Sửa lỗi JSON khi website nằm trong thư mục con

Triệu chứng: mở thiệp báo `Unexpected token '<' ... is not valid JSON`.

Bản cũ gọi `/events/...` từ gốc domain. Với website ở
`http://103.124.95.145/~nhconvrx/public`, đường dẫn phải bắt đầu bằng
`/~nhconvrx/public/events/...`. Bản sửa lấy địa chỉ API từ URL thiệp do Laravel tạo.

Chép đè bốn tệp trong gói vào đúng đường dẫn, tính từ thư mục chứa `artisan`:

- `public/one-page.js`
- `public/personal-page.js`
- `resources/views/home.blade.php`
- `resources/views/event.blade.php`

Sau đó chạy trên terminal hosting:

```sh
php artisan view:clear
```

Tải lại trang bằng Ctrl + F5 rồi thử mở thiệp. Bản sửa này không cần nhập SQL,
chạy seeder hoặc đổi mật khẩu. Nếu có lỗi gửi email/phiên đăng nhập, trang sẽ
hiển thị thông báo của máy chủ thay vì lỗi đọc JSON.

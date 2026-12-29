# Tùy chỉnh website

1. Chạy website bằng `CHAY-WEB.bat`, bật MySQL trong Laragon.
2. Vào `/admin` và đăng nhập bằng mật khẩu quản trị hiện tại.
3. Chọn **Giao diện & nội dung** hoặc mở `/admin/design`.
4. Đổi tên website, tải logo và ảnh; chọn phông chữ, màu sắc, cỡ chữ, khoảng cách và bo góc.
5. Bật hoặc tắt cột bên, trò chơi, ảnh kỷ niệm và lời chúc của đơn vị.
6. Tìm và mở từng mục nội dung để sửa văn bản, bao gồm lời chúc gợi ý.
7. Nhấn **Lưu giao diện & nội dung**, rồi mở trang công khai để xem kết quả.

Bản xem trước trong admin minh họa phong cách. Các chỉnh sửa được áp dụng cho mọi khách truy cập sau khi lưu. Chức năng quản lý thành viên, nhập CSV và duyệt lời chúc vẫn ở `/admin`.

Cấu hình lưu trong bản ghi `site_design` của bảng `settings` hiện có, không cần migration mới. Ảnh lưu trong `public/uploads/design`; sao lưu cả thư mục này cùng cơ sở dữ liệu. Ảnh cũ được giữ lại để không làm hỏng các trang đang mở.

Hỗ trợ ảnh PNG/JPG/WebP tối đa 4 MB. Có bốn lựa chọn phông chữ; trình chỉnh sửa nội dung dùng văn bản thuần. Các thành phần có bố cục đáp ứng sẵn, chưa hỗ trợ kéo thả hoặc viết HTML tùy ý.

## Lọc lời chúc

Tên người gửi và lời chúc được kiểm tra trên máy chủ. Từ chửi tục rõ ràng bị từ chối và người gửi được nhắc sửa. Nội dung có dấu hiệu xúc phạm hoặc đe dọa được lưu ở trạng thái chờ duyệt, chưa xuất hiện ở trang chủ, thiệp hoặc bảng lời chúc. Vào `/admin`, mục **Duyệt lời chúc** để duyệt hoặc ẩn; lời chúc chờ duyệt được xếp trước.

Bộ lọc nhận diện một số cách viết không dấu, chèn dấu cách/dấu chấm và ký tự vô hình. Đây là bộ lọc theo từ/cụm từ, có thể bỏ sót hoặc nhận nhầm; admin vẫn có thể ẩn lời chúc đã hiển thị. Danh sách lọc nằm trong `app/Services/WishModeration.php`.

## Quay quà sinh nhật qua Gmail

1. Vào `/admin/email`, đăng ký Gmail gửi thư và tên người gửi. Bật xác minh hai bước trên Google và tạo mật khẩu ứng dụng theo [hướng dẫn Google](https://support.google.com/accounts/answer/185833?hl=vi). Nhập mật khẩu ứng dụng 16 ký tự trong admin, không gửi mật khẩu qua chat.
2. Lưu cấu hình, sau đó cập nhật email nhận mã trong hồ sơ từng thành viên ở `/admin`.
3. Đúng ngày sinh nhật, người nhận chọn tên mình tại **Vòng quay quà sinh nhật**, bấm **Gửi mã bí mật qua email**, nhập mã rồi quay.
4. Mỗi món quà có xác suất 1/3: **Gậy đấm lưng**, **Móc khóa**, **Bộ bình chiết du lịch**. Kết quả do máy chủ chọn và lưu trước khi chạy hiệu ứng quay.
5. Mỗi thành viên có một lượt cho mỗi kỳ sinh nhật/năm, không phụ thuộc trình duyệt. Nhập lại đúng mã sau khi quay chỉ xem lại kết quả. Kết quả cũng nằm trong admin để giao quà.

Mã có hiệu lực 10 phút, khóa sau 5 lần nhập sai, chờ 60 giây giữa các lần gửi lại và tối đa 5 email cho một kỳ sinh nhật. Mã gửi lại thay mã cũ, không cấp thêm lượt. Mã chỉ gửi tới email trong hồ sơ do admin quản lý; người gửi không tự nhập email đích. Các giới hạn được kiểm tra trên máy chủ.

Mật khẩu ứng dụng Gmail được mã hóa trong bảng `settings`, dùng SMTP Gmail qua TLS cổng 465. Cần giữ nguyên `APP_KEY` khi chuyển máy và sao lưu database. Không có thông tin Gmail thật thì website chưa thể gửi mã; chế độ `MAIL_MAILER=log` không được coi là đã gửi thư thành công. Gmail chưa được kiểm tra gửi thư thật cho tới khi chủ website cấu hình thông tin đăng nhập.

## Admin mới và email kết quả

Menu bên trái chia theo công việc: **Tổng quan**, **Thành viên**, **Lời chúc**, **Quà tặng**, **Nhập danh sách**, **Giao diện & nội dung**, **Gmail gửi thư**, **Mẫu thiệp**, **Kho kỷ niệm**. Trên điện thoại, dùng nút menu ở thanh trên cùng.

- Thành viên: tìm theo tên/đơn vị/email, lọc tháng sinh, phân trang, thêm hoặc sửa trong cửa sổ riêng, xóa có xác nhận. Xóa thành viên sẽ ẩn khỏi trang công khai và giữ lịch sử sinh nhật cùng kết quả quà.
- Lời chúc: tìm nội dung/người gửi, lọc trạng thái, sửa, duyệt, ẩn hoặc xóa. Bộ lọc ngôn từ vẫn áp dụng khi sửa nội dung.
- Quà tặng: tìm người nhận/tên quà, xem thời gian quay và trạng thái email kết quả. Khi quay xong, website gửi một email chứa tên món quà đến đúng địa chỉ đã nhận mã. Lỗi email không hủy kết quả, không cấp thêm lượt. Admin dùng **Gửi lại email** cho kết quả chưa gửi thành công; cần chờ ít nhất 60 giây giữa các lần thử. Email đã được đánh dấu gửi thành công sẽ không gửi lại khi tải trang hoặc nhập lại mã.

Giao diện dùng phông cục bộ có ký tự tiếng Việt và giữ lựa chọn phông chữ của website. Admin dùng Be Vietnam Pro thống nhất; không cần tải phông từ Google Fonts.

## Truy cập từ máy khác trong cùng Wi-Fi/LAN

- Bật MySQL trong Laragon và chạy `CHAY-WEB.bat`. Script tự tìm IP Wi-Fi/Ethernet đang kết nối và mở thêm website ở cổng 8000 trên IP đó, đồng thời giữ localhost.
- Chạy `MO-CONG-LAN.bat` một lần và chấp nhận quyền Administrator để cho phép cổng 8000 qua Windows Firewall. Chỉ các địa chỉ trong mạng nội bộ được cho phép. Chạy lại tệp này khi đổi mạng/IP.
- Người dùng cùng mạng mở `http://IP-CUA-MAY-CHU:8000/`. IP hiện được in trong cửa sổ khởi động. Trang quản trị ở cùng địa chỉ với đuôi `/admin`.
- Giữ máy chủ bật và website đang chạy. Điện thoại cần kết nối cùng Wi-Fi. Wi-Fi khách hoặc mạng có chặn kết nối giữa các thiết bị cần được quản trị mạng cho phép.
- Không cần mở cổng MySQL hoặc cấu hình chuyển tiếp cổng trên router. Chế độ này dành cho sử dụng trong mạng nội bộ.

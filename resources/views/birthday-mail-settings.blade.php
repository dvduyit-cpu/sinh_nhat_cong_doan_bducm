@extends('layout')
@section('title','Email sinh nhật tự động | '.$site['site_name'])
@section('content')
<div class="admin-page-heading"><div><p class="admin-kicker">GỬI YÊU THƯƠNG NGÀY SINH NHẬT</p><h1>Email sinh nhật tự động</h1><p>Gửi lúc 07:00 theo giờ Việt Nam, chỉ khi có sinh nhật hôm đó. Thiệp cá nhân kèm sẵn mã mở thiệp có hiệu lực 24 giờ, người nhận không cần bấm gửi mã.</p></div><a class="button secondary" href="{{ route('admin.email') }}">Cấu hình Gmail gửi thư</a></div>
<section class="panel"><h2>Gửi thử email sinh nhật</h2><p>Nhập email muốn nhận thử và chọn loại thư. Các thư sử dụng mẫu đã lưu; thông báo tổng hợp minh họa 3 người sinh nhật. Bạn không cần thêm người nhận vào danh sách thành viên.</p>
<form method="post" action="{{ route('admin.birthday-mail.test') }}">@csrf
<label for="birthday-test-recipient">Email nhận thiệp thử<input id="birthday-test-recipient" type="email" name="recipient" value="{{ old('recipient') }}" placeholder="ban@example.com" maxlength="254" required autocomplete="email"></label>
<label for="birthday-test-kind">Loại thư gửi thử<select id="birthday-test-kind" name="kind" required><option value="both" @selected(old('kind','both')==='both')>Cả hai: thiệp cá nhân và thông báo tổng hợp</option><option value="greeting" @selected(old('kind','both')==='greeting')>Thiệp chúc mừng cá nhân</option><option value="notice" @selected(old('kind','both')==='notice')>Thông báo tổng hợp sinh nhật cho nội bộ</option></select></label>
<button type="submit">Gửi email thử</button>
</form><p>Lưu mẫu bên dưới trước nếu vừa chỉnh sửa. Nút trong thư thử dẫn về trang chủ website. Gửi thử không tạo thành viên, lượt quà hoặc đánh dấu đã gửi sinh nhật chính thức.</p></section>
<form method="post" action="{{ route('admin.birthday-mail.update') }}">@csrf @method('PUT')
<section class="panel"><h2>Thiết lập chung</h2>
<label>Địa chỉ website công khai<input type="url" name="web_url" value="{{ old('web_url',$templates['web_url']) }}" required maxlength="500" placeholder="https://ten-mien.vn"></label>
<p>Nhập cả thư mục con nếu có, ví dụ http://103.124.95.145/~nhconvrx/public. Các nút trong email sẽ dẫn về địa chỉ này.</p>
<label>Màu chủ đạo của thiệp<input type="color" name="color" value="{{ old('color',$templates['color']) }}" required></label>
<label>Chữ ký cuối email<textarea name="signature" required maxlength="500" rows="3">{{ old('signature',$templates['signature']) }}</textarea></label>
<p>Mẫu được lưu dưới dạng văn bản. Dùng <code>{name}</code> cho tên người nhận, <code>{date}</code> cho ngày sinh nhật; mẫu thông báo có thêm <code>{birthdays}</code> cho danh sách người sinh nhật.</p>
</section>
@foreach(['greeting'=>'Thiệp gửi người có sinh nhật hôm nay','notice'=>'Thông báo gửi các thành viên nội bộ'] as $kind=>$label)
<section class="panel"><div class="panel-heading"><h2>{{ $label }}</h2><a href="{{ route('admin.birthday-mail.preview',$kind) }}" target="_blank" rel="noopener">Xem trước mẫu đã lưu ↗</a></div>
<input type="hidden" name="{{ $kind }}_enabled" value="0"><label class="check-row"><input type="checkbox" name="{{ $kind }}_enabled" value="1" @checked(old($kind.'_enabled',$templates[$kind.'_enabled']))>Bật gửi tự động lúc 7h</label>
@foreach(['subject'=>'Tiêu đề email','title'=>'Tiêu đề trên thiệp','body'=>'Nội dung lời gửi','button'=>'Nhãn nút truy cập website'] as $field=>$title)
<label>{{ $title }}@if($field==='body')<textarea name="{{ $kind }}_{{ $field }}" rows="7" maxlength="6000" required>{{ old($kind.'_'.$field,$templates[$kind.'_'.$field]) }}</textarea>@else<input name="{{ $kind }}_{{ $field }}" value="{{ old($kind.'_'.$field,$templates[$kind.'_'.$field]) }}" maxlength="500" required>@endif</label>
@endforeach
@if($kind==='notice')<p>Mỗi thành viên đang hiển thị và có email hợp lệ nhận một thư riêng, liệt kê người sinh nhật hôm nay cùng link vào gửi lời chúc. Thành viên đã ẩn hoặc đã xóa không nhận thư.</p>@endif
</section>@endforeach
<button type="submit">Lưu mẫu email và thông báo</button>
</form>
<section class="panel" style="margin-top:24px"><h2>Vận hành lịch gửi trên hosting</h2><p>Lưu Gmail hoặc cấu hình SMTP và đặt cron chạy Laravel Scheduler mỗi phút. Khi đến 07:00 giờ Việt Nam, hệ thống gửi cả hai loại thư đang bật. Ngày không có sinh nhật sẽ không gửi thư.</p><code>* * * * * cd /duong-dan/du-an &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</code><p>Kiểm tra lịch: <code>php artisan schedule:list</code>. Mẫu đã lưu được dùng ở lần gửi tiếp theo; không tự gửi lại thư đã gửi thành công trong ngày.</p></section>
@endsection

@extends('layout')
@section('title','Cấu hình Gmail | '.$site['site_name'])
@section('content')
<section class="panel narrow"><h1>Gmail gửi thư</h1><p>Tài khoản gửi mã mở thiệp, kết quả quà và các email sinh nhật tự động lúc 7h.</p>
<p>{{ $gmailConfigured?'Đã lưu cấu hình. Bạn có thể gửi email thử bên dưới.':'Chưa cấu hình Gmail.' }}</p>
<form method="post" action="{{ route('admin.email.update') }}">@csrf @method('PUT')
<label>Địa chỉ Gmail gửi thư<input type="email" name="address" value="{{ old('address',$gmailAddress) }}" required maxlength="254" autocomplete="email"></label>
<label>Tên hiển thị người gửi<input name="name" value="{{ old('name',$gmailName) }}" required maxlength="120"></label>
<label>Mật khẩu ứng dụng Google<input type="password" name="app_password" autocomplete="new-password" @required(!$gmailConfigured) placeholder="{{ $gmailConfigured?'Để trống để giữ mật khẩu đã lưu':'16 ký tự từ Google' }}"></label>
<p>Mật khẩu được mã hóa khi lưu và không hiển thị lại trong biểu mẫu.</p>
<button type="submit">Lưu Gmail gửi mã</button>
</form>
<p><a href="{{ route('admin.birthday-mail') }}">Chỉnh thiệp sinh nhật và thông báo nội bộ lúc 7h →</a></p>
<hr>
<h2>Gửi email thử</h2>
<p>Lưu cấu hình bên trên trước khi gửi thử. Email thử giúp kiểm tra kết nối, không tạo quà hoặc mã nhận quà.</p>
<form method="post" action="{{ route('admin.email.test') }}">@csrf
<label>Email nhận thử<input type="email" name="recipient" value="{{ old('recipient', $gmailAddress) }}" maxlength="254" required></label>
<button type="submit" @disabled(!$gmailConfigured)>Gửi email thử</button>
</form>
<ol><li>Bật xác minh hai bước cho tài khoản Google gửi thư.</li><li>Mở <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer">Mật khẩu ứng dụng Google</a>, tạo mật khẩu cho website sinh nhật.</li><li>Nhập mật khẩu ứng dụng vào biểu mẫu này và lưu.</li><li>Vào quản lý thành viên để thêm email người nhận.</li></ol>
<p><a href="https://support.google.com/accounts/answer/185833?hl=vi" target="_blank" rel="noopener noreferrer">Hướng dẫn chính thức của Google</a>. Nếu không thấy mục mật khẩu ứng dụng, hãy kiểm tra điều kiện tài khoản theo hướng dẫn này.</p>
<a href="{{ route('admin') }}">← Quản lý thành viên và kết quả quà</a>
</section>
@endsection

@extends('emails.birthday-layout')
@section('email-content')
<p style="font-size:12px;letter-spacing:3px;color:#a47b35;margin:0 0 22px">MỘT NGÀY ĐẶC BIỆT · {{ \Carbon\Carbon::parse($event->date)->format('d / m / Y') }}</p>
<div style="font-size:58px;line-height:1.4;margin:12px 0">🎂</div>
<h1 style="color:{{ $settings['color'] }};font-size:30px;line-height:1.5;margin:16px 0 24px">{{ $heading }}</h1>
<div style="width:90px;height:2px;background:#d5b36b;margin:0 auto 28px"></div>
@if($event->birthdayAge() !== null)
<p style="font-size:20px;line-height:1.6;color:{{ $settings['color'] }};font-weight:bold;margin:0 0 24px">Chúc mừng sinh nhật lần thứ {{ $event->birthdayAge() }}!</p>
@endif
<p style="font-size:16px;line-height:1.95;color:#4c5873;text-align:left;white-space:pre-line">{{ $messageBody }}</p>
@if($code)
<p style="font-size:16px;line-height:1.8;color:#4c5873">Mã mở thiệp của bạn:</p>
<p style="font-size:32px;letter-spacing:6px;font-weight:bold;color:{{ $settings['color'] }};margin:16px 0">{{ $code }}</p>
<p style="font-size:14px;line-height:1.8;color:#4c5873">Mã có hiệu lực 24 giờ kể từ khi gửi. @if($codeExpiresAt)Hết hạn lúc {{ \Carbon\Carbon::parse($codeExpiresAt)->format('H:i d/m/Y') }} (giờ Việt Nam). @endif Vào trang chung, chọn thiệp mang tên <strong>{{ $event->name }}</strong> và nhập mã trên để mở thiệp. Không chia sẻ mã này.</p>
@endif
<p style="margin:32px 0"><a href="{{ rtrim($settings['web_url'], '/').'/' }}" style="display:inline-block;background:{{ $settings['color'] }};color:#fff;text-decoration:none;padding:16px 26px;border-radius:9px;font-weight:bold">{{ $settings['greeting_button'] }}</a></p>
@if($isTest)<p style="font-size:12px;line-height:1.8;color:#a47b35">Đây là email thử với tên minh họa Nguyễn An. Mã 123456 chỉ để minh họa, không mở thiệp thật. Nút trên dẫn về trang chủ website.</p>@endif
<p style="font-size:12px;line-height:1.8;color:#78849a">Thiệp và những lời chúc được lưu riêng cho bạn. Nếu mã hết hạn, bạn có thể yêu cầu mã mới trên website; mã mới sẽ thay thế mã cũ.</p>
@endsection

@extends('emails.birthday-layout')
@section('email-content')
<p style="font-size:12px;letter-spacing:3px;color:#a47b35;margin:0 0 22px">MỘT NGÀY ĐẶC BIỆT · {{ \Carbon\Carbon::parse($event->date)->format('d / m / Y') }}</p>
<div style="font-size:58px;line-height:1.4;margin:12px 0">🎂</div>
<h1 style="color:{{ $settings['color'] }};font-size:30px;line-height:1.5;margin:16px 0 24px">{{ $heading }}</h1>
<div style="width:90px;height:2px;background:#d5b36b;margin:0 auto 28px"></div>
<p style="font-size:16px;line-height:1.95;color:#4c5873;text-align:left;white-space:pre-line">{{ $messageBody }}</p>
<p style="margin:32px 0"><a href="{{ $isTest ? rtrim($settings['web_url'], '/').'/' : \App\Services\BirthdayMailSettings::cardUrl($event->id) }}" style="display:inline-block;background:{{ $settings['color'] }};color:#fff;text-decoration:none;padding:16px 26px;border-radius:9px;font-weight:bold">{{ $settings['greeting_button'] }}</a></p>
@if($isTest)<p style="font-size:12px;line-height:1.8;color:#a47b35">Đây là email thử với tên minh họa Nguyễn An. Nút trên dẫn về trang chủ website.</p>@endif
<p style="font-size:12px;line-height:1.8;color:#78849a">Thiệp và những lời chúc được lưu riêng cho bạn. Mã mở thiệp sẽ gửi đến email cá nhân khi bạn yêu cầu trên website.</p>
@endsection

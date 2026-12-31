@extends('emails.birthday-layout')
@section('email-content')
<p style="font-size:12px;letter-spacing:3px;color:#a47b35">NIỀM VUI TRONG ĐẠI GIA ĐÌNH · {{ today()->format('d / m / Y') }}</p>
<h1 style="color:{{ $settings['color'] }};font-size:28px;line-height:1.5;margin:20px 0">{{ $heading }}</h1>
<p style="font-size:16px;line-height:1.95;color:#4c5873;text-align:left;white-space:pre-line">{{ $messageBody }}</p>
@if($isTest)<p style="font-size:12px;line-height:1.8;color:#a47b35">Đây là thư thử với danh sách sinh nhật minh họa. Nút bên dưới dẫn về khu gửi lời chúc trên trang chủ.</p>@endif
<ul style="margin:24px 0;padding-left:24px;text-align:left;color:{{ $settings['color'] }};font-size:19px;line-height:2">
@foreach($events as $birthday)<li><strong>{{ $birthday->name }}</strong></li>@endforeach
</ul>
<p style="margin:28px 0"><a href="{{ \App\Services\BirthdayMailSettings::wishUrl() }}" style="display:inline-block;background:{{ $settings['color'] }};color:white;text-decoration:none;border-radius:8px;padding:14px 22px">{{ $settings['notice_button'] }} →</a></p>
@endsection

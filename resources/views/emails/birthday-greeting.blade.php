<!doctype html>
<html lang="vi"><meta charset="utf-8"><body>
<h2>Chúc mừng sinh nhật {{ $event->name }}!</h2>
<p>{{ $event->greeting }}</p>
<p><a href="{{ route('events.show', $event) }}">Mở thiệp sinh nhật và nhận lời chúc từ đồng nghiệp</a></p>
<p>Ban Chấp hành Công đoàn cơ sở Phân hiệu Trường Đại học Bình Dương tại Cà Mau</p>
</body></html>

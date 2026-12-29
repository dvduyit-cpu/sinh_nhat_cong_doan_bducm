<section id="birthday-gifts" class="reference-section gift-draw-section">
<div class="section-heading"><span>🎁</span><div><h2>Vòng quay quà sinh nhật</h2><p>Ba món quà · Cơ hội bằng nhau · Một lượt cho mỗi kỳ sinh nhật</p></div></div>
<div class="gift-draw-layout">
<div class="gift-wheel-stage"><span class="gift-wheel-pointer" aria-hidden="true">▼</span><div class="gift-wheel" data-gift-wheel aria-hidden="true"><span>Gậy đấm lưng</span><span>Móc khóa</span><span>Bộ bình chiết<br>du lịch</span><b>🎁</b></div><p>Gậy đấm lưng · Móc khóa · Bộ bình chiết du lịch</p></div>
@if($events->isNotEmpty())
<form id="gift-draw-form" class="gift-draw-form" data-code-url="{{ url('/events') }}" data-csrf="{{ csrf_token() }}">
<label for="gift-person">Người sinh nhật<select id="gift-person" name="event" required>@foreach($events as $birthday)<option value="{{ $birthday->id }}">{{ $birthday->name }}</option>@endforeach</select></label>
<p>Mã chỉ được gửi đến email của người sinh nhật đã đăng ký với quản trị viên.</p>
<button type="button" class="secondary" data-send-gift-code>Gửi mã bí mật qua email</button>
<label for="gift-code">Mã bí mật gồm 6 số<input id="gift-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required placeholder="Nhập mã trong email"></label>
<small>Mã có hiệu lực 10 phút, tối đa 5 lần nhập sai. Gửi lại mã không tạo thêm lượt quay.</small>
<button type="submit" data-spin-gift>Xác thực & quay quà một lần</button>
<p data-gift-status role="status" aria-live="polite"></p><div class="gift-draw-result" data-gift-result role="status" hidden></div>
</form>
@else<p>Vòng quay sẽ mở khi có người sinh nhật hôm nay.</p>@endif
</div></section>
@push('styles')<link rel="stylesheet" href="{{ asset('gift-draw.css') }}?v=1">@endpush
@push('scripts')<script src="{{ asset('gift-draw.js') }}?v=1" defer></script>@endpush

<section id="birthday-gifts" class="reference-section gift-draw-section">
<div class="section-heading"><span>🎁</span><div><h2>Vòng quay quà sinh nhật</h2><p>Ba món quà · Cơ hội bằng nhau · Một lượt cho mỗi kỳ sinh nhật</p></div></div>
<div class="gift-draw-layout">
<div class="gift-wheel-stage">
<span class="wheel-eyebrow">MỘT VÒNG QUAY · MỘT NIỀM VUI</span>
<h3>Hôm nay, may mắn gọi tên bạn!</h3>
<div class="wheel-scene" data-wheel-scene>
<span class="wheel-spark spark-one" aria-hidden="true">✦</span><span class="wheel-spark spark-two" aria-hidden="true">✧</span><span class="wheel-spark spark-three" aria-hidden="true">✦</span>
<div class="wheel-shell">
<div class="wheel-lights" aria-hidden="true">@for($light=0;$light<24;$light++)<i style="--light:{{ $light }}"></i>@endfor</div>
<div class="gift-wheel" data-gift-wheel aria-hidden="true">
<span class="wheel-prize prize-massager"><svg viewBox="0 0 64 64"><path d="M21 47 38 20" stroke="#fff7e8" stroke-width="8" stroke-linecap="round"/><path d="m23 47 8-13" stroke="#c37455" stroke-width="9" stroke-linecap="round"/><rect x="27" y="11" width="29" height="15" rx="7" transform="rotate(30 41 18)" fill="#fff4df"/><path d="m33 13 14 8" stroke="#dd9a72" stroke-width="3" stroke-linecap="round"/></svg><b>Gậy đấm<br>lưng</b></span>
<span class="wheel-prize prize-keychain"><svg viewBox="0 0 64 64"><circle cx="28" cy="20" r="11" fill="none" stroke="#fff5ce" stroke-width="5"/><path d="m33 29 4 9" stroke="#fff5ce" stroke-width="4"/><path d="m38 34 5 8 10 2-7 7 1 10-9-5-9 5 2-10-8-7 10-2Z" fill="#ffedab" transform="translate(0 -5)"/></svg><b>Móc khóa</b></span>
<span class="wheel-prize prize-travel"><svg viewBox="0 0 64 64"><rect x="13" y="23" width="17" height="30" rx="5" fill="#ffffff"/><rect x="17" y="15" width="9" height="10" rx="2" fill="#9a8add"/><rect x="35" y="28" width="17" height="25" rx="5" fill="#e5e0ff"/><rect x="39" y="20" width="9" height="10" rx="2" fill="#c3b7f7"/><path d="M17 36h9m13 4h9" stroke="#b2a1ee" stroke-width="3" stroke-linecap="round"/></svg><b>Bộ bình chiết<br>du lịch</b></span>
</div>
<div class="wheel-hub" aria-hidden="true"><span>🎁</span><small>LUCKY DAY</small></div>
<span class="gift-wheel-pointer" aria-hidden="true"><i></i></span>
</div><div class="wheel-plinth" aria-hidden="true"></div>
</div>
<div class="wheel-prize-legend"><span><i></i>Gậy đấm lưng</span><span><i></i>Móc khóa</span><span><i></i>Bộ bình chiết du lịch</span></div>
<p class="wheel-fair-note">✧ Ba món quà, mỗi món một cơ hội bằng nhau</p>
</div>
@if($events->isNotEmpty())
<form id="gift-draw-form" class="gift-draw-form" data-code-url="{{ url('/events') }}" data-csrf="{{ csrf_token() }}">
<div class="gift-form-intro"><span>ĐẶC QUYỀN NGÀY SINH NHẬT</span><h3>Mở khóa món quà của bạn</h3><p>Chỉ một chút hồi hộp, một bất ngờ thật xinh.</p></div>
<div class="gift-form-step"><span>01</span><b>Chọn tên & nhận mã</b></div>
<label for="gift-person">Người sinh nhật<select id="gift-person" name="event" required>@foreach($events as $birthday)<option value="{{ $birthday->id }}">{{ $birthday->name }}</option>@endforeach</select></label>
<p>Mã chỉ được gửi đến email của người sinh nhật đã đăng ký với quản trị viên.</p>
<button type="button" class="secondary" data-send-gift-code>Gửi mã bí mật qua email</button>
<div class="gift-form-step"><span>02</span><b>Nhập mã & đón bất ngờ</b></div>
<label for="gift-code">Mã bí mật gồm 6 số<input id="gift-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required placeholder="Nhập mã trong email"></label>
<small>Mã có hiệu lực 10 phút, tối đa 5 lần nhập sai. Gửi lại mã không tạo thêm lượt quay.</small>
<button type="submit" data-spin-gift>✦ Quay ngay · Đón quà xinh</button>
<p data-gift-status role="status" aria-live="polite"></p><div class="gift-draw-result" data-gift-result role="status" hidden></div>
</form>
@else<p>Vòng quay sẽ mở khi có người sinh nhật hôm nay.</p>@endif
</div></section>
@push('styles')<link rel="stylesheet" href="{{ asset('gift-draw.css') }}?v=3">@endpush
@push('scripts')<script src="{{ asset('gift-draw.js') }}?v=3" defer></script>@endpush

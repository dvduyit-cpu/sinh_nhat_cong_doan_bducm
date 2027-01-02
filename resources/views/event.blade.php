@extends('layout')
@section('celebrating', $unlocked ? '1' : '0')
@section('title','Góc kỷ niệm của '.$event->name.' | '.$site['site_name'])
@push('styles')<link rel="stylesheet" href="{{ asset('personal-page.css') }}?v=8"><link rel="stylesheet" href="{{ asset('gift-popup.css') }}?v=2">@endpush
@push('scripts')<script src="{{ asset('personal-page.js') }}?v=5" defer></script>@endpush
@section('content')
<div class="personal-page" data-personal-page data-unlocked="{{ $unlocked ? '1' : '0' }}">
    <nav class="personal-nav" aria-label="Điều hướng"><a href="{{ route('home') }}#birthdays">← Tất cả thiệp</a><span class="personal-organization">{{ $site['site_name'] }}</span><span>{{ \Carbon\Carbon::parse($event->date)->format('d / m / Y') }}</span></nav>
    <header class="personal-hero">
        <span class="personal-eyebrow">MỘT NGÀY ĐẶC BIỆT · MỘT NGƯỜI ĐẶC BIỆT</span>
        <h1>Góc kỷ niệm của<strong>{{ $event->name }}</strong></h1>
        <div class="personal-birthday-date">{{ sprintf('%02d/%02d', $event->person->day, $event->person->month) }}{{ $event->person->birth_year ? '/'.$event->person->birth_year : ' · Chưa cập nhật năm sinh' }}</div>
        <p class="personal-unit">{{ $event->unit }}</p>
        <div class="personal-hero-art" aria-hidden="true"><x-birthday-character :theme="$event->person->theme()" /></div>
        <p>Nơi lưu giữ những người đã nhớ đến bạn, những lời chúc và niềm vui qua từng năm tháng.</p>
    </header>
    @if(!$unlocked)
        <section class="personal-lock" aria-labelledby="unlock-title">
            <span class="lock-illustration" aria-hidden="true">💌</span><h2 id="unlock-title">Mở trang kỷ niệm của bạn</h2><p>Email chúc mừng sinh nhật được gửi tự động kèm mã mở thiệp, có hiệu lực 24 giờ. Nhập mã trong email để xem lời chúc và mở hộp quà.</p>
            <form data-personal-unlock data-send-url="{{ route('card.code',$event) }}" action="{{ route('card.unlock',$event) }}">@csrf
                <label for="personal-code">Mã mở thiệp gồm 6 số</label><input id="personal-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required placeholder="Nhập mã trong email">
                <button type="submit">Mở góc kỷ niệm →</button><p role="status" aria-live="polite" data-unlock-status></p>
                <details><summary>Chưa nhận được email hoặc mã đã hết hạn?</summary><p>Kiểm tra cả thư rác. Chỉ gửi lại nếu cần mã mới; mã mới thay thế mã cũ.</p><button type="button" class="personal-secondary" data-send-code>Gửi lại mã qua email</button></details>
            </form>
        </section>
    @else
        <div class="personal-columns">
            <section class="personal-wishes" aria-labelledby="personal-wishes-title">
                <span class="personal-eyebrow">GỬI BẠN NGÀN YÊU THƯƠNG</span><h2 id="personal-wishes-title">Những lời chúc dành cho bạn</h2>
                <nav class="keepsake-years" aria-label="Kỷ niệm theo năm">@foreach($keepsakes as $memory)<a href="{{ route('events.show',$memory) }}" @if($memory->id===$event->id) aria-current="page" @endif><strong>{{ \Carbon\Carbon::parse($memory->date)->format('Y') }}</strong><span>{{ \Carbon\Carbon::parse($memory->date)->format('d / m') }} · {{ $memory->wishes_count }} lời chúc</span></a>@endforeach</nav>
                <p class="personal-wish-total"><span class="card-wish-count">{{ $wishes->count() }}</span> lời chúc · Mỗi lời là một niềm vui</p>
                <a class="personal-secondary keepsake-export" href="{{ route('events.keepsake',$event) }}" target="_blank" rel="noopener">↓ In / Lưu lời chúc của bạn thành PDF</a>
                <div class="personal-feed" data-keepsake-url="{{ route('events.memories',$event) }}">@include('partials.keepsake-wishes',['wishes'=>$wishes])</div><p class="feed-status" role="status"></p>
                <p class="keepsake-note">Lời chúc được lưu cùng ngày gửi và người gửi. Bạn có thể quay lại đường dẫn này để xem những kỷ niệm cũ.</p>
            </section>
            <aside class="personal-gift" aria-labelledby="personal-gift-title">
                <span class="personal-eyebrow">BẤT NGỜ DÀNH RIÊNG CHO BẠN</span><h2 id="personal-gift-title">Một hộp quà, ngàn niềm vui</h2><p>Một món quà nhỏ từ Công đoàn, gửi cùng lời chúc tuổi mới thật rực rỡ.</p>
                <form id="personal-gift-form" action="{{ route('gift.draw',$event) }}" data-completed="{{ $remainingSpins > 0 ? '0' : '1' }}">@csrf
                    <input type="hidden" name="request_id" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <p data-spins-remaining>Còn {{ $remainingSpins }} lượt nhận quà.</p>
                    <button type="submit" class="present-button {{ $gift && !$remainingSpins ? 'is-open' : '' }}" aria-label="Mở hộp quà sinh nhật" @disabled($remainingSpins <= 0)>
                        <span class="present-scene" aria-hidden="true"><span class="present-halo"></span><span class="present-orbit orbit-one"></span><span class="present-orbit orbit-two"></span><span class="present-rays"></span><span class="present-spark spark-a">✦</span><span class="present-spark spark-b">✧</span><span class="present-spark spark-c">✦</span><span class="present-spark spark-d">✧</span><span class="present-shadow"></span><span class="present-surprise">✦</span><span class="present-bow"></span><span class="present-lid"></span><span class="present-body"></span><span class="present-ribbon"></span><span class="present-tag">DÀNH<br>RIÊNG BẠN ♡</span><span class="present-confetti">✦ · ✧ · ✦</span></span>
                        <span class="present-caption">{{ $remainingSpins > 0 ? ($gift ? 'Bạn có thêm lượt · Chạm để mở quà' : 'Chạm nhẹ · Mở điều bất ngờ') : 'Hộp quà của kỳ sinh nhật đã khép lại' }}</span>
                    </button>
                    <div class="present-result" data-present-result @if(!$gift) hidden @endif><span class="present-result-icon" aria-hidden="true" data-prize-icon>🎁</span><span>MÓN QUÀ DÀNH RIÊNG CHO BẠN</span><strong data-prize-name>{{ $gift }}</strong><p>Chúc bạn một tuổi mới an vui và thật nhiều hạnh phúc!</p></div>
                    <p class="present-note">Một lượt trong ngày sinh nhật và các lượt bổ sung do quản trị viên cấp. Quà đã mở luôn được lưu lại.</p><p data-gift-status role="status" aria-live="polite"></p>
                </form>
                <h3>Quà đã nhận trong kỳ này</h3><ul data-gift-history>@foreach($giftHistory as $award)<li data-award-id="{{ $award->id }}">{{ $award->prize }} · {{ \Carbon\Carbon::parse($award->drawn_at)->format('d/m/Y H:i') }}</li>@endforeach</ul>
            </aside>
        </div>
        <dialog class="gift-popup" data-gift-popup aria-labelledby="gift-popup-title" aria-describedby="gift-popup-message">
            <canvas data-gift-fireworks aria-hidden="true"></canvas>
            <div class="gift-popup-content">
                <button type="button" class="gift-popup-close" data-close-gift-popup aria-label="Đóng thông báo">×</button>
                <span class="gift-popup-icon" data-popup-icon aria-hidden="true">🎁</span>
                <p class="gift-popup-eyebrow">MÓN QUÀ DÀNH RIÊNG CHO BẠN</p>
                <h2 id="gift-popup-title">Chúc mừng bạn đã nhận được phần quà</h2>
                <strong class="gift-popup-prize" data-popup-prize></strong>
                <p id="gift-popup-message" data-popup-message></p>
                <section class="gift-popup-history"><h3>Quà đã nhận trong kỳ này</h3><ul data-popup-history></ul></section>
                <button type="button" data-close-gift-popup autofocus>Tuyệt quá · Đóng</button>
            </div>
        </dialog>
    @endif
</div>
@endsection

@extends('layout')
@section('celebrating', $unlocked ? '1' : '0')
@section('title','Góc kỷ niệm của '.$event->name.' | '.$site['site_name'])
@push('styles')<link rel="stylesheet" href="{{ asset('personal-page.css') }}?v=2">@endpush
@push('scripts')<script src="{{ asset('personal-page.js') }}?v=3" defer></script>@endpush
@section('content')
<div class="personal-page" data-personal-page data-unlocked="{{ $unlocked ? '1' : '0' }}">
    <nav class="personal-nav" aria-label="Điều hướng"><a href="{{ route('home') }}#birthdays">← Tất cả thiệp</a><span>{{ $site['site_name'] }}</span><span>{{ \Carbon\Carbon::parse($event->date)->format('d / m / Y') }}</span></nav>
    <header class="personal-hero">
        <span class="personal-eyebrow">MỘT NGÀY ĐẶC BIỆT · MỘT NGƯỜI ĐẶC BIỆT</span>
        <h1>Góc kỷ niệm của<strong>{{ $event->name }}</strong></h1><p>{{ $event->unit }}</p>
        <div class="personal-hero-art" aria-hidden="true"><x-birthday-character :theme="$event->person->theme()" /></div>
        <p>Nơi lưu giữ những người đã nhớ đến bạn, những lời chúc và niềm vui qua từng năm tháng.</p>
    </header>
    @if(!$unlocked)
        <section class="personal-lock" aria-labelledby="unlock-title">
            <span class="lock-illustration" aria-hidden="true">💌</span><h2 id="unlock-title">Mở trang kỷ niệm của bạn</h2><p>Nhập mã gửi đến email cá nhân đã đăng ký để xem lời chúc và mở hộp quà.</p>
            <form data-personal-unlock data-send-url="{{ route('card.code',$event) }}" action="{{ route('card.unlock',$event) }}">@csrf
                <button type="button" class="personal-secondary" data-send-code>Gửi mã qua email cá nhân</button>
                <label for="personal-code">Mã mở thiệp gồm 6 số</label><input id="personal-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required placeholder="Nhập mã trong email">
                <button type="submit">Mở góc kỷ niệm →</button><p role="status" aria-live="polite" data-unlock-status></p>
            </form>
        </section>
    @else
        <div class="personal-columns">
            <section class="personal-wishes" aria-labelledby="personal-wishes-title">
                <span class="personal-eyebrow">GỬI BẠN NGÀN YÊU THƯƠNG</span><h2 id="personal-wishes-title">Những lời chúc dành cho bạn</h2>
                <nav class="keepsake-years" aria-label="Kỷ niệm theo năm">@foreach($keepsakes as $memory)<a href="{{ route('events.show',$memory) }}" @if($memory->id===$event->id) aria-current="page" @endif><strong>{{ \Carbon\Carbon::parse($memory->date)->format('Y') }}</strong><span>{{ \Carbon\Carbon::parse($memory->date)->format('d / m') }} · {{ $memory->wishes_count }} lời chúc</span></a>@endforeach</nav>
                <p class="personal-wish-total"><span class="card-wish-count">{{ $wishes->count() }}</span> lời chúc · Mỗi lời là một niềm vui</p>
                <div class="personal-feed" data-keepsake-url="{{ route('events.memories',$event) }}">@include('partials.keepsake-wishes',['wishes'=>$wishes])</div><p class="feed-status" role="status"></p>
                <p class="keepsake-note">Lời chúc được lưu cùng ngày gửi và người gửi. Bạn có thể quay lại đường dẫn này để xem những kỷ niệm cũ.</p>
            </section>
            <aside class="personal-gift" aria-labelledby="personal-gift-title">
                <span class="personal-eyebrow">BẤT NGỜ DÀNH RIÊNG CHO BẠN</span><h2 id="personal-gift-title">Một hộp quà, ngàn niềm vui</h2><p>Một món quà nhỏ từ Công đoàn, gửi cùng lời chúc tuổi mới thật rực rỡ.</p>
                <form id="personal-gift-form" action="{{ route('gift.draw',$event) }}" data-completed="{{ $gift ? '1' : '0' }}">@csrf
                    <button type="submit" class="present-button {{ $gift ? 'is-open' : '' }}" aria-label="Mở hộp quà sinh nhật" @disabled($gift || !$event->visibleToday())>
                        <span class="present-scene" aria-hidden="true"><span class="present-halo"></span><span class="present-orbit orbit-one"></span><span class="present-orbit orbit-two"></span><span class="present-rays"></span><span class="present-spark spark-a">✦</span><span class="present-spark spark-b">✧</span><span class="present-spark spark-c">✦</span><span class="present-spark spark-d">✧</span><span class="present-shadow"></span><span class="present-surprise">✦</span><span class="present-bow"></span><span class="present-lid"></span><span class="present-body"></span><span class="present-ribbon"></span><span class="present-tag">DÀNH<br>RIÊNG BẠN ♡</span><span class="present-confetti">✦ · ✧ · ✦</span></span>
                        <span class="present-caption">{{ $gift ? 'Một bất ngờ đã trở thành kỷ niệm' : ($event->visibleToday() ? 'Chạm nhẹ · Mở điều bất ngờ' : 'Hộp quà của kỳ sinh nhật đã khép lại') }}</span>
                    </button>
                    <div class="present-result" data-present-result @if(!$gift) hidden @endif><span class="present-result-icon" aria-hidden="true" data-prize-icon>🎁</span><span>MÓN QUÀ DÀNH RIÊNG CHO BẠN</span><strong data-prize-name>{{ $gift }}</strong><p>Chúc bạn một tuổi mới an vui và thật nhiều hạnh phúc!</p></div>
                    <p class="present-note">Mỗi kỳ sinh nhật một món quà. Món quà đã mở sẽ được lưu cùng những lời chúc của năm ấy.</p><p data-gift-status role="status" aria-live="polite"></p>
                </form>
            </aside>
        </div>
        <div class="personal-bottom">✧ Một ngày đáng nhớ, những yêu thương còn mãi ✧</div>
    @endif
</div>
@endsection

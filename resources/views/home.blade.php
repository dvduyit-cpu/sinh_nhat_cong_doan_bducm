@extends('layout')
@section('title', $site['site_name'] . ' | Sinh nhật')
@section('celebrating', $events->isNotEmpty() ? '1' : '0')
@push('styles')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Montserrat:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('reference.css') }}?v=2">
<link rel="stylesheet" href="{{ asset('one-page.css') }}?v=2">@endpush
@push('scripts')
    <script src="{{ asset('reference.js') }}?v=4" defer></script>
<script src="{{ asset('one-page.js') }}?v=3" defer></script>@endpush
@section('content')
@php($wishes = $events->flatMap->wishes->sortByDesc('sequence'))
@php($quickWishes = [$site['quick_1'], $site['quick_2'], $site['quick_3']])
<div class="birthday-layout without-sidebar one-page">
    <div class="birthday-main">
        <header class="union-header"><a href="{{ route('home') }}" class="union-brand">@if($site['logo'])<img
        class="site-logo" src="{{ asset($site['logo']) }}" alt="Logo">@else<span>♧</span>@endif
                {{ $site['site_name'] }}</a>
            <nav class="union-links" aria-label="Điều hướng chính"><a href="#birthdays">Sinh nhật</a><a
                    href="#send-wish">Lời chúc</a><a href="#birthdays">Quà trong thiệp</a></nav>
            <details class="union-menu">
                <summary aria-label="Mở menu">☰</summary>
                <nav><a href="#birthdays">{{ $site['copy_1'] }}</a><a href="#send-wish">{{ $site['extra_1'] }}</a><a
                        href="#memories">{{ $site['copy_2'] }}</a><a
                        href="{{ route('admin') }}">{{ $site['extra_2'] }}</a></nav>
            </details>
        </header>
        <section class="union-banner">@if($site['logo'])<img src="{{ asset($site['logo']) }}" alt="Logo Công đoàn">@else<span class="banner-monogram">BĐU</span>@endif<div><strong>CÔNG ĐOÀN PHÂN HIỆU</strong><h2>Góc sinh nhật yêu thương</h2><p>Trao lời chúc – Gửi yêu thương – Gắn kết đồng nghiệp</p></div><span class="banner-gift" aria-hidden="true">🎁</span></section>
        <section class="birthday-hero">
            <div><span class="hero-eyebrow">{{ $site['hero_eyebrow'] }} · {{ today()->format('d / m / Y') }}</span>
                <h1>{{ $site['extra_3'] }}<br><em>{{ $site['copy_3'] }}</em></h1>
                <p>{{ $site['extra_4'] }}<br>{{ $site['copy_4'] }}</p><span
                    class="gold-spark">{{ $site['copy_5'] }}</span>
                <div class="hero-actions"><a href="#send-wish">Gửi lời chúc ↗</a><a href="#birthdays">Thiệp sinh nhật</a></div>
            </div><img src="{{ asset($site['hero_image'] ?: 'birthday-cake.svg') }}"
                alt="Bánh sinh nhật kem trắng với ba ngọn nến" class="hero-cake">
        </section>
        <section id="birthdays" class="reference-section">
            <div class="section-heading"><span>♧</span>
                <div>
                    <h2>{{ $site['copy_1'] }}</h2>
                    <p>{{ $site['copy_6'] }}</p>
                </div><span class="today-count">{{ $events->count() }} nhân sự</span>
            </div>
            <div class="selected-card-tools" data-selected-tools hidden><button type="button"
                    data-return-cards>{{ $site['copy_7'] }}</button><span data-selected-name></span><button
                    type="button" data-personal-heart>{{ $site['copy_8'] }}</button></div>
            <div class="cards greeting-grid">@foreach($events as $event)<x-greeting-card :event="$event"
            :person="$event->person" />@endforeach</div>
            @if($events->isEmpty())
            <div class="reference-empty">{{ $site['copy_10'] }}</div>@endif
        </section>
        <section id="send-wish" class="wish-lounge">
            <div class="wish-form-heading"><span>💌</span>
                <h2>{{ $site['extra_1'] }}</h2>
                <p>{{ $site['copy_11'] }}</p>
            </div>
            <div class="wish-form-layout">
                <div class="letter-illustration" aria-hidden="true">
                    <span>♥</span><b>✉</b></div>
                @if($events->isNotEmpty())
                <div>@include('partials.wish-form', ['homeForm' => true])</div>@else<p>{{ $site['copy_15'] }}</p>@endif
            </div>
        </section>
        <section id="memories" class="reference-section keepsake-frame" data-feed-scope>
            <div class="section-heading"><span>✧</span><div><h2>Khung lưu lời chúc</h2><p>Gói lại những lời yêu thương, giữ một ngày thật đáng nhớ.</p></div><button type="button" data-print-wishes>In / Lưu PDF</button></div>
            <div class="keepsake-paper"><span class="hero-eyebrow">CÔNG ĐOÀN PHÂN HIỆU · {{ today()->format('d / m / Y') }}</span><h3>Những lời chúc yêu thương</h3><div class="colleague-wishes" data-feed-url="{{ route('wishes.public') }}">@include('partials.wish-list', ['wishes' => $wishes])</div><span class="feed-status" role="status"></span></div>
        </section>
        @if($site['show_greeting'])
            <section class="union-greeting"><span class="gold-spark">{{ $site['copy_30'] }}</span>
                <h2>{{ $site['extra_11'] }}</h2>
                <div class="gold-rule">✦</div>
                <p>{{ $site['copy_31'] }}</p>
            </section>
        @endif
        <div class="union-footer"><b>{{ $site['site_name'] }}</b><span>{{ $site['copy_33'] }}</span></div>
    </div>
</div>
<dialog id="card-unlock" aria-labelledby="unlock-title"><form data-unlock-form data-csrf="{{ csrf_token() }}"><button type="button" class="unlock-close" aria-label="Đóng">×</button><span class="unlock-icon">💌</span><h2 id="unlock-title">Một tấm thiệp dành riêng cho bạn</h2><p data-unlock-name></p><p>Nhận mã tại email cá nhân đã đăng ký để mở thiệp và khám phá món quà sinh nhật.</p><button type="button" data-card-code>Gửi mã qua email cá nhân</button><label>Mã mở thiệp<input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required placeholder="Nhập mã gồm 6 số"></label><button type="submit">Mở thiệp →</button><p data-unlock-status role="status" aria-live="polite"></p></form></dialog>
@endsection

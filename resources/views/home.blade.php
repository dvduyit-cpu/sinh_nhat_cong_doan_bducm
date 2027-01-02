@extends('layout')
@section('title', $site['site_name'] . ' | Sinh nhật')
@section('celebrating', $events->isNotEmpty() ? '1' : '0')
@push('styles')
    <link rel="stylesheet" href="{{ asset('fonts/hero-fonts.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('reference.css') }}?v=2">
<link rel="stylesheet" href="{{ asset('one-page.css') }}?v=7">@endpush
@push('scripts')
    <script src="{{ asset('reference.js') }}?v=4" defer></script>
<script src="{{ asset('one-page.js') }}?v=5" defer></script>@endpush
@section('content')
@php($quickWishes = [$site['quick_1'], $site['quick_2'], $site['quick_3']])
<div class="birthday-layout without-sidebar one-page">
    <div class="birthday-main">
        <section class="union-banner">
            @if($site['union_logo'])<img src="{{ asset($site['union_logo']) }}" alt="Logo Công đoàn" style="--logo-size:{{ (int) $site['union_logo_size'] }}px;--logo-mobile-size:{{ (int) $site['union_logo_mobile_size'] }}px">@endif
            @if($site['logo'])<img src="{{ asset($site['logo']) }}" alt="Logo Phân hiệu" style="--logo-size:{{ (int) $site['logo_size'] }}px;--logo-mobile-size:{{ (int) $site['logo_mobile_size'] }}px">@else<span class="banner-monogram">BĐU</span>@endif
            <div><strong>{{ $site['site_name'] }}</strong><h2>{{ $site['banner_title'] }}</h2><p>{{ $site['banner_subtitle'] }}</p></div>
        </section>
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
<dialog id="card-unlock" aria-labelledby="unlock-title"><form data-unlock-form data-csrf="{{ csrf_token() }}"><button type="button" class="unlock-close" aria-label="Đóng">×</button><span class="unlock-icon">💌</span><h2 id="unlock-title">Một tấm thiệp dành riêng cho bạn</h2><p data-unlock-name></p><p>Email chúc mừng sinh nhật được gửi tự động kèm mã mở thiệp, có hiệu lực 24 giờ. Bạn chỉ cần nhập mã trong email để mở thiệp.</p><label>Mã mở thiệp<input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required placeholder="Nhập mã trong email"></label><button type="submit">Mở thiệp →</button><p data-unlock-status role="status" aria-live="polite"></p><details><summary>Chưa nhận được email hoặc mã đã hết hạn?</summary><p>Kiểm tra cả thư rác. Chỉ gửi lại nếu cần mã mới; mã mới thay thế mã cũ.</p><button type="button" data-card-code>Gửi lại mã qua email</button></details></form></dialog>
@endsection

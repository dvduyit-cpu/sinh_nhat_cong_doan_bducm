@php($adminArea = request()->routeIs('admin', 'admin.*', 'archive', 'templates'))
<!doctype html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#142d58">
    <title>@yield('title', 'Góc kỷ niệm | Sinh nhật')</title>
    <link rel="preload" href="{{ asset('fonts/type-1.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ asset('fonts/type-5.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ asset('fonts/type.css') }}?v=13">
    <link rel="stylesheet" href="{{ asset('style.css') }}?v=13">
    <link rel="stylesheet" href="{{ asset('cards.css') }}?v=13">
    <link rel="stylesheet" href="{{ asset('party.css') }}?v=13">
    <link rel="stylesheet" href="{{ asset('atelier.css') }}?v=13">
    <link rel="stylesheet" href="{{ asset('flip-cards.css') }}?v=13">
    <script src="{{ asset('birthday.js') }}?v=15" defer></script>
    <script src="{{ asset('birthday-music.js') }}?v=15" defer></script>
    @if(request()->routeIs('events.show') && ($unlocked ?? false))<script src="{{ asset('background-music.js') }}?v=4" defer></script>@endif
    <script src="{{ asset('party.js') }}?v=17" defer></script>
    <script src="{{ asset('flip-cards.js') }}?v=16" defer></script>
    <link rel="stylesheet" href="{{ asset('envelopes.css') }}?v=13">@stack('styles')
    <link rel="stylesheet" href="{{ asset('customization.css') }}?v=1">
    <style>
        :root {
            --site-primary: {{ $site['primary'] }};
            --site-accent: {{ $site['accent'] }};
            --site-background: {{ $site['background'] }};
            --site-surface: {{ $site['surface'] }};
            --site-text: {{ $site['text_color'] }};
            --site-font: {!! \App\Services\SiteSettings::FONTS[$site['font']] !!};
            --site-gap: {{ (int) $site['spacing'] }}px;
            --site-radius: {{ (int) $site['radius'] }}px;
            --site-size: {{ (int) $site['font_size'] }}px;
            @foreach(['heading', 'birthday', 'description'] as $part)
            --hero-{{ $part }}-font: {!! \App\Services\SiteSettings::HERO_FONTS[$site['hero_'.$part.'_font']] !!};
            --hero-{{ $part }}-size: {{ (int) $site['hero_'.$part.'_size'] }}px;
            --hero-{{ $part }}-mobile-size: {{ (int) $site['hero_'.$part.'_mobile_size'] }}px;
            --hero-{{ $part }}-weight: {{ (int) $site['hero_'.$part.'_weight'] }};
            --hero-{{ $part }}-style: {{ $site['hero_'.$part.'_style'] === 'italic' ? 'italic' : 'normal' }};
            @endforeach
        }
    </style>@if($adminArea)
        <link rel="stylesheet" href="{{ asset('admin.css') }}?v=3">
    <script src="{{ asset('admin.js') }}?v=3" defer></script>@else
    <link rel="stylesheet" href="{{ asset('site-refresh.css') }}?v=2">@endif
    <link rel="stylesheet" href="{{ asset('card-motion.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('hero-typography.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('card-alignment.css') }}?v=1">
</head>

<body
    class="{{ $adminArea ? (session('admin') ? 'admin-area' : 'admin-login-page') : '' }} {{ View::yieldContent('celebrating') === '1' ? 'party-page' : '' }} {{ request()->routeIs('home') ? 'reference-page' : '' }} {{ request()->routeIs('events.show') ? 'public-detail' : '' }}"
    @if(request()->routeIs('events.show') && ($unlocked ?? false) && $site['music_file']) data-music-src="{{ asset($site['music_file']) }}" @endif
    data-music-volume="{{ (int) $site['music_volume'] }}" data-celebrating="@yield('celebrating', '0')" data-midnight="{{ today()->addDay()->getTimestamp() * 1000 }}">
    <div class="ambient" aria-hidden="true"><i></i><i></i><i></i></div><canvas id="celebration"
        aria-hidden="true"></canvas>
    @if($adminArea && session('admin')) @include('partials.admin-shell') @endif
    <main>@if(session('warning'))
    <p class="notice error" role="alert">{{ session('warning') }}</p>@endif @if(session('success'))
        <p class="notice" role="status">{{ session('success') }}</p>@endif
        @if($errors->any())
            <div class="notice error" role="alert">@foreach($errors->all() as $error)
            <p>{{ $error }}</p>@endforeach
        </div>@endif
        @yield('content')
    </main>
    @unless(request()->routeIs('events.show'))
    <footer>{{ $site['site_name'] }} · Gửi ngàn yêu thương</footer>
    @endunless
    @if(View::yieldContent('celebrating') === '1')<button type="button" id="celebrate-button" class="celebrate-button">🎉
    Tung niềm vui</button>@endif
    <script src="{{ asset('celebration.js') }}?v=3" defer></script>
    @stack('scripts')
</body>

</html>

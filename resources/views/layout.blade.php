<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#142d58"><title>@yield('title','Góc kỷ niệm | Sinh nhật')</title>
<link rel="preload" href="{{ asset('fonts/type-1.ttf') }}" as="font" type="font/ttf" crossorigin><link rel="preload" href="{{ asset('fonts/type-5.ttf') }}" as="font" type="font/ttf" crossorigin><link rel="stylesheet" href="{{ asset('fonts/type.css') }}?v=13"><link rel="stylesheet" href="{{ asset('style.css') }}?v=13"><link rel="stylesheet" href="{{ asset('cards.css') }}?v=13"><link rel="stylesheet" href="{{ asset('party.css') }}?v=13"><link rel="stylesheet" href="{{ asset('atelier.css') }}?v=13"><link rel="stylesheet" href="{{ asset('flip-cards.css') }}?v=13"><script src="{{ asset('birthday.js') }}?v=15" defer></script><script src="{{ asset('birthday-music.js') }}?v=15" defer></script><script src="{{ asset('party.js') }}?v=15" defer></script><script src="{{ asset('flip-cards.js') }}?v=13" defer></script><link rel="stylesheet" href="{{ asset('envelopes.css') }}?v=13">@stack('styles')</head>
<body class="{{ View::yieldContent('celebrating')==='1'?'party-page':'' }} {{ request()->routeIs('home')?'reference-page':'' }}" data-celebrating="@yield('celebrating','0')" data-midnight="{{ today()->addDay()->getTimestamp()*1000 }}">
<div class="ambient" aria-hidden="true"><i></i><i></i><i></i></div><canvas id="celebration" aria-hidden="true"></canvas>
@if(session('admin') && request()->routeIs('admin','archive','templates'))
<header><a class="brand" href="{{ route('admin') }}"><span>✦</span><div>GÓC KỶ NIỆM<small>Quản trị sinh nhật</small></div></a><nav><a href="{{ route('home') }}">Xem trang công khai</a><a href="{{ route('admin') }}">Tất cả thành viên</a><a href="{{ route('templates') }}">Mẫu thiệp</a><a href="{{ route('archive') }}">Kỷ niệm</a></nav></header>
@endif
<main>@if(session('success'))<p class="notice" role="status">{{ session('success') }}</p>@endif
@if($errors->any())<div class="notice error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@yield('content')</main><footer>Góc kỷ niệm · Gửi ngàn yêu thương</footer>
@if(View::yieldContent('celebrating')==='1')<button type="button" id="celebrate-button" class="celebrate-button">🎉 Tung niềm vui</button>@endif
<script src="{{ asset('celebration.js') }}?v=2" defer></script>
@stack('scripts')
</body></html>

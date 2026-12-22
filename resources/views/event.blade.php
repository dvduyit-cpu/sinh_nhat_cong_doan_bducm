@extends('layout')
@section('celebrating','1')
@section('title','Chúc mừng sinh nhật '.$event->name.' | Góc kỷ niệm')
@section('content')
<div class="selected-card-tools"><a href="{{ route('home') }}">T&#7845;t c&#7843; thi&#7879;p</a><span>D&#224;nh ri&#234;ng cho {{ $event->name }}</span><button type="button" data-personal-heart>G&#7917;i tim &#9825;</button></div><button type="button" class="music-toggle music-dock" aria-pressed="false">&#9835; B&#7853;t nh&#7841;c sinh nh&#7853;t</button>
<div class="detail-card-wrap"><x-greeting-card :event="$event" :person="$event->person" :detail="true" /></div>
@endsection

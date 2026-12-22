@extends('layout')
@section('content')
<h1>Kho kỷ niệm</h1><p>Lịch sử sinh nhật dành cho quản trị.</p><div class="cards">@forelse($events as $event)<article class="panel"><small>{{ $event->date }}</small><h2>{{ $event->name }}</h2><a href="{{ route('events.show',$event) }}">Xem kỷ niệm</a></article>@empty<p>Chưa có kỷ niệm.</p>@endforelse</div>
@endsection

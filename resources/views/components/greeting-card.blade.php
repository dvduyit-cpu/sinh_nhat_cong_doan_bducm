@props(['event','person','detail'=>false,'preview'=>false])
@php($theme=$person->theme())
@php($personalWishes=$preview?collect():($event->relationLoaded('wishes')?$event->wishes:$event->wishes()->where('status','approved')->get()))
@unless($preview)<section class="flip-card {{ $detail?'flip-detail':'' }}" data-event="{{ $event->id }}"><div class="flip-card-inner">@endunless
<article class="greeting-card card-front theme-{{ $theme }} {{ $detail?'card-detail':'' }}" aria-label="Thiệp sinh nhật {{ $event->name }}">
<div class="envelope-heading"><p class="card-overline">M&#7896;T L&#193; TH&#431; SINH NH&#7852;T</p><h2 class="envelope-title">Happy Birthday</h2><span class="envelope-date">{{ \Carbon\Carbon::parse($event->date)->format('d . m . Y') }}</span></div>
<div class="card-art" aria-hidden="true"><x-birthday-character :theme="$theme" /></div>
@if($preview)<div class="envelope-open">@else<a class="envelope-open" href="{{ route('events.show',$event) }}" data-open-card aria-expanded="false" aria-controls="card-back-{{ $event->id }}" aria-label="M&#7903; thi&#7879;p c&#7911;a {{ $event->name }}">@endif
<span class="envelope-letter" aria-hidden="true"><span>&#9825;</span><em>M&#7897;t tu&#7893;i m&#7899;i,<br>ng&#224;n &#273;i&#7873;u t&#7889;t &#273;&#7865;p.</em></span><span class="envelope-folds" aria-hidden="true"></span><span class="envelope-lid" aria-hidden="true"></span><span class="envelope-seal" aria-hidden="true">&#9829;</span>
<span class="envelope-recipient"><span>G&#7916;I &#272;&#7870;N</span><strong>{{ $event->name }}</strong><small>{{ $event->unit }}</small></span>
@if($preview)</div>@else</a>@endif
<p class="envelope-invitation">&#9829; Ch&#7841;m &#273;&#7875; m&#7903; nh&#7919;ng l&#7901;i y&#234;u th&#432;&#417;ng</p>
@if(!$preview)<span class="personal-wish-hint"><span data-front-wish-count>{{ $personalWishes->count() }}</span> l&#7901;i ch&#250;c d&#224;nh ri&#234;ng cho {{ $event->name }}</span>@endif
</article>
@unless($preview)
<article class="greeting-card card-back theme-{{ $theme }}" id="card-back-{{ $event->id }}" aria-label="Lời chúc dành cho {{ $event->name }}" aria-hidden="true" inert data-feed-scope>
<div class="card-grain" aria-hidden="true"></div><div class="back-toolbar"><button type="button" class="flip-close" data-close-card>Đóng thiệp</button><span class="back-heart" aria-hidden="true">♡</span></div>
<div class="back-title"><p class="card-overline">MỌI YÊU THƯƠNG ĐỀU Ở ĐÂY</p><h2>{{ $event->name }}</h2><p><span class="card-wish-count">{{ $personalWishes->count() }}</span> lời chúc, thật nhiều niềm vui</p></div>
<div class="personal-feed" data-feed-url="{{ route('wishes.public',['event'=>$event->id,'layout'=>'card']) }}">@include('partials.card-wishes',['wishes'=>$personalWishes])</div><span class="feed-status" role="status"></span>
@if($event->visibleToday())<form method="post" action="{{ route('wishes.store',$event) }}" class="personal-wish-form public-wish-form">@csrf<label class="screen-reader-only" for="sender-{{ $event->id }}">Tên của bạn</label><input id="sender-{{ $event->id }}" name="sender" maxlength="100" required placeholder="Tên của bạn" autocomplete="name"><label class="screen-reader-only" for="message-{{ $event->id }}">Lời chúc dành cho {{ $event->name }}</label><textarea id="message-{{ $event->id }}" name="message" maxlength="1000" required rows="2" placeholder="Gửi {{ $event->name }} một điều thật đẹp…"></textarea><button type="submit">Gửi lời chúc ♡</button></form>@endif
</article></div></section>
@endunless

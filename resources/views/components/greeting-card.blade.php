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
@if(session('unlocked_cards.'.$event->id))
@include('partials.open-card')
@else
<button type="button" data-close-card>Đóng thiệp</button><p>Nhập mã email để mở thiệp.</p>
@endif
</article></div></section>
@endunless

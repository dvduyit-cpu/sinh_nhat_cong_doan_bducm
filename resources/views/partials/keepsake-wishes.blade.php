@forelse($wishes->sortByDesc('time')->groupBy(fn($wish)=>\Carbon\Carbon::parse($wish->time)->format('Y-m')) as $month=>$messages)
<section class="keepsake-month" aria-label="Tháng {{ \Carbon\Carbon::parse($month.'-01')->format('m / Y') }}">
    <h3><span>Tháng {{ \Carbon\Carbon::parse($month.'-01')->format('m / Y') }}</span><small>{{ $messages->count() }} lời chúc</small></h3>
    @foreach($messages as $wish)<article class="personal-wish" data-wish-id="{{ $wish->id }}"><div><span class="personal-avatar" aria-hidden="true">{{ mb_substr($wish->sender,0,1) }}</span><b>{{ $wish->sender }}</b><time datetime="{{ \Carbon\Carbon::parse($wish->time)->toIso8601String() }}">{{ \Carbon\Carbon::parse($wish->time)->format('H:i · d/m/Y') }}</time></div><p class="wish-text">{{ $wish->message }}</p><span class="personal-heart" aria-hidden="true">♡</span></article>@endforeach
</section>
@empty<div class="wish-empty personal-empty"><span aria-hidden="true">💌</span><p>Chưa có lời chúc trong kỷ niệm này.<br>Những lời yêu thương gửi đến bạn sẽ được lưu tại đây.</p></div>@endforelse

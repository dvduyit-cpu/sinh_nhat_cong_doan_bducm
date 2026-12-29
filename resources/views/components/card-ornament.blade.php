@props(['theme'])
<svg class="card-emblem" viewBox="0 0 140 104" fill="none" aria-hidden="true">
    @if($theme === 'rose')
        <path d="M70 81C53 65 41 51 43 35M70 81C87 64 101 52 99 35M70 81V39" stroke="currentColor" />
        <path d="M57 66C36 70 32 52 37 48C47 47 57 54 57 66ZM84 65C104 68 109 51 103 47C92 46 83 53 84 65Z"
            fill="currentColor" opacity=".25" />
        <g transform="translate(70 30)">@foreach(range(0, 5) as $petal)
            <ellipse cy="-10" rx="7" ry="13" transform="rotate({{ $petal * 60 }})" fill="currentColor" opacity=".25"
        stroke="currentColor" stroke-width=".5" />@endforeach
            <circle r="5" fill="currentColor" opacity=".75" />
        </g>
        <g transform="translate(42 35) scale(.56)">@foreach(range(0, 4) as $petal)
            <ellipse cy="-9" rx="7" ry="12" transform="rotate({{ $petal * 72 }})" fill="currentColor" opacity=".4" />
        @endforeach
            <circle r="4" fill="currentColor" />
        </g>
        <g transform="translate(99 32) scale(.62)">@foreach(range(0, 4) as $petal)
            <ellipse cy="-9" rx="7" ry="12" transform="rotate({{ $petal * 72 }})" fill="currentColor" opacity=".3" />
        @endforeach
            <circle r="4" fill="currentColor" />
        </g>
    @elseif($theme === 'ruby')
        <path d="M70 49C24 55 21 12 46 18C58 21 64 36 70 49ZM70 49C116 55 119 12 94 18C82 21 76 36 70 49Z"
            stroke="currentColor" stroke-width="1.4" />
        <path
            d="M68 49C55 59 56 73 42 87L58 83L64 91C76 71 73 60 73 50M74 50C86 60 83 73 97 83L86 81L79 88C69 74 70 60 70 51"
            fill="currentColor" opacity=".2" stroke="currentColor" stroke-width=".8" />
        <path d="M65 44H77V54H65Z" fill="currentColor" opacity=".7" />
    @else
        <circle cx="70" cy="48" r="32" stroke="currentColor" opacity=".3" />
        <circle cx="70" cy="48" r="25" stroke="currentColor" opacity=".2" />
        <path d="M70 12L76 41L105 48L76 55L70 84L64 55L35 48L64 41Z" fill="currentColor" opacity=".16"
            stroke="currentColor" />
        <path d="M70 22L74 44L96 48L74 52L70 74L66 52L44 48L66 44Z" stroke="currentColor" stroke-width=".8" />
        <circle cx="70" cy="48" r="3" fill="currentColor" />
    @endif
    <path d="M20 96H52M88 96H120" stroke="currentColor" stroke-width=".6" opacity=".35" />
    <path d="M70 92L74 96L70 100L66 96Z" fill="currentColor" opacity=".5" />
</svg>
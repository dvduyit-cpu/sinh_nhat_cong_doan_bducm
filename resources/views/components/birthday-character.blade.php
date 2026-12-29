@props(['theme'])
<div class="toon-scene toon-{{ $theme }}" aria-hidden="true"><span class="toon-float-heart heart-one">♡</span><span
        class="toon-float-heart heart-two">♡</span><span class="toon-twinkle">✦</span>
    <svg class="birthday-toon" viewBox="0 0 220 172" fill="none">
        <ellipse class="toon-shadow" cx="110" cy="156" rx="49" ry="7" fill="currentColor" opacity=".1" />
        <g class="toon-body">
            <path d="M63 104C47 95 34 83 36 72" class="toon-arm arm-left" />
            <path d="M158 104C179 97 188 83 184 70" class="toon-arm arm-right" />
            <path d="M88 144L82 151M133 144L140 151" stroke="var(--toon-line)" stroke-width="8"
                stroke-linecap="round" />
            <rect x="59" y="68" width="103" height="77" rx="27" fill="var(--toon-fill)" />
            <path
                d="M59 89V82C59 63 162 63 162 82V89C155 102 148 86 141 97C131 112 123 86 113 97C102 110 94 86 84 97C75 109 66 89 59 89Z"
                fill="var(--toon-icing)" />
            <ellipse cx="110.5" cy="74" rx="51.5" ry="15" fill="var(--toon-top)" />
            <path d="M75 124H147" stroke="var(--toon-icing)" opacity=".4" stroke-width="2" stroke-linecap="round" />
            <g class="toon-face">
                <g class="toon-eyes">
                    <ellipse cx="91" cy="107" rx="3.7" ry="5" fill="var(--toon-line)" />
                    <ellipse cx="130" cy="107" rx="3.7" ry="5" fill="var(--toon-line)" />
                </g>
                <ellipse cx="80" cy="115" rx="8" ry="4" fill="#ed8e9d" opacity=".65" />
                <ellipse cx="141" cy="115" rx="8" ry="4" fill="#ed8e9d" opacity=".65" />
                <path class="toon-smile" d="M102 112Q110 123 119 112" stroke="var(--toon-line)" stroke-width="2.8"
                    stroke-linecap="round" />
            </g>
            <rect x="106" y="32" width="10" height="39" rx="3" fill="var(--toon-candle)" />
            <path d="M108 38L115 43M108 49L115 54M108 60L115 65" stroke="#fff" stroke-width="2" opacity=".7" />
            <path class="toon-flame" d="M111 29C96 24 106 11 113 6C111 17 126 23 111 29Z" fill="#f0bf65" />
        </g>
        <g class="toon-balloon">
            <path d="M183 62C190 33 190 28 188 20" stroke="var(--toon-foil)" stroke-width="1" />
            <path d="M188 25C172 15 164 8 171 1C178-5 186 0 188 5C193-4 208-2 208 7C208 15 195 22 188 25Z"
                fill="var(--toon-heart)" />
        </g>
    </svg>
</div>
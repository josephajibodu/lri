{{-- A Santa hat for the logo's I over Christmas. The logo's wrapper places it with --hat-x, --hat-y and --hat-w. --}}
<svg {{ $attributes->class('xmas-hat') }} viewBox="0 0 41 38" width="41" height="38" aria-hidden="true" focusable="false" data-christmas="{{ \App\Support\ChristmasSeason::secondsLeft() }}">
    <path d="M6 31C7 17 14 4 26 3c7 0 11 5 11 11-3-3-7-2-8 1 1 6 2 11 3 16Z" fill="#D7263D" stroke="#1C1917" stroke-width="2.5" stroke-linejoin="round"/>
    <rect x="4" y="28" width="28" height="8" rx="4" fill="#fff" stroke="#1C1917" stroke-width="2.5"/>
    <circle cx="37" cy="16" r="3.5" fill="#fff" stroke="#1C1917" stroke-width="2.5"/>
</svg>

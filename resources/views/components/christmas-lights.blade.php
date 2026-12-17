{{-- A string of small lights hanging from the bottom edge of the header over Christmas, twinkling slowly. --}}
<span {{ $attributes->class('xmas-lights') }} aria-hidden="true">
    @for ($bulb = 0; $bulb < 28; $bulb++)
        <i></i>
    @endfor
</span>

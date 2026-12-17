<header {{ $attributes->class('site-head') }}>
    <div class="wrap head-row">
        <a class="brand" href="{{ route('home') }}#top" aria-label="Let’s Run Ibadan, back to top">
            @if (\App\Support\ChristmasSeason::isOn())
                <span class="brand-mark">
                    <x-logo-mark class="brand-logo" />
                    <x-christmas-hat />
                </span>
            @else
                <x-logo-mark class="brand-logo" />
            @endif
            <span class="brand-name">Let’s Run Ibadan</span>
        </a>
        <nav class="site-nav" id="site-nav" aria-label="Sections">
            <a href="{{ route('disco-run') }}#tickets">Silent Disco Ticket</a>
            <a href="{{ route('home') }}#tribes">Tribes</a>
            <a href="{{ route('home') }}#routes">Routes</a>
            <a href="{{ route('home') }}#events">Events</a>
            <a href="{{ route('home') }}#faq">FAQ</a>
            <a href="{{ route('gallery') }}">Gallery</a>
            <a href="{{ route('founders') }}">Founders</a>
            {{-- Pace setters is hidden from the nav for now; the page itself is still live --}}
            {{-- <a href="{{ route('pace-setters') }}">Pace setters</a> --}}
        </nav>
        @isset($cta)
            {{ $cta }}
        @else
            <a class="btn btn-yellow btn-sm" href="{{ route('home') }}#join">Join LRI</a>
        @endisset
        <button class="nav-toggle" type="button" aria-controls="site-nav" aria-expanded="false" aria-label="Menu" data-nav-toggle>
            <span class="nav-toggle-bars" aria-hidden="true"></span>
        </button>
    </div>
    @if (\App\Support\ChristmasSeason::isOn())
        <x-christmas-lights />
    @endif
</header>

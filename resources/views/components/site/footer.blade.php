<footer class="site-foot">
    <div class="wrap">
        <p class="foot-word" id="foot-word" aria-label="Let’s Run Ibadan">Let’s run Ibadan</p>
        <div class="foot-row">
            @if (\App\Support\ChristmasSeason::isOn())
                <span class="foot-mark">
                    <x-logo class="foot-logo" />
                    <x-christmas-hat />
                </span>
            @else
                <x-logo class="foot-logo" />
            @endif
            <p class="foot-tag">Everyone · Every pace · One community</p>
            @if (\App\Support\ChristmasSeason::isOn())
                <p class="foot-xmas" data-christmas="{{ \App\Support\ChristmasSeason::secondsLeft() }}">Merry Christmas from all of us at LRI</p>
            @endif
            <div class="foot-links">
                <a href="{{ config('lri.links.instagram') }}" target="_blank" rel="noopener">Instagram</a>
                <a href="{{ config('lri.links.tiktok') }}" target="_blank" rel="noopener">TikTok</a>
                <a href="{{ config('lri.links.strava') }}" target="_blank" rel="noopener">Strava</a>
                <a href="{{ config('lri.links.member_form') }}" target="_blank" rel="noopener">Member form</a>
                <a href="{{ route('gallery') }}">Gallery</a>
                <a href="{{ route('founders') }}">Founders</a>
                <a href="{{ route('pace-setters') }}">Pace setters</a>
                <a href="{{ route('disco-run') }}">Silent Disco Run</a>
                <a href="#top">Back to top ↑</a>
            </div>
        </div>
    </div>
</footer>

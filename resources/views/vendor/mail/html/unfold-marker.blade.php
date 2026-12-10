{{--
    A code that is different every time an email is rendered, hidden from the reader.
    Gmail folds the end of an email behind "•••" when it matches an earlier email in the
    same conversation; this makes the end differ, so Gmail shows it in full.
--}}
<div class="unfold-marker" style="display: none; font-size: 1px; line-height: 1px; max-height: 0; max-width: 0; mso-hide: all; opacity: 0; overflow: hidden; color: transparent;">{{ \Illuminate\Support\Str::random(16) }}</div>

{{-- Selar's embed widgets on this site, for testing them; local only (routes/web.php). Snippets pasted as-is, exactly as a merchant copies them from the Selar dashboard. --}}
<x-layouts.app title="Selar widgets · Let’s Run Ibadan" description="Test page for Selar's embeddable product widgets." robots="noindex, nofollow" :canonical="route('selar-widgets')">
    <x-site.header />

    <main>
        <section class="sec sec-paper" id="selar-widgets">
            <div class="wrap">
                <div class="sec-head">
                    <p class="label">Testing</p>
                    <h2>Selar widgets</h2>
                    <p class="sec-lede">Raw embed snippets, pasted the way a merchant would paste them. Only on local.</p>
                </div>
                @verbatim
                <div class="selar-embed-variant" style="margin-top: 1.5rem">
                    <p class="label">Staging, product only (no other settings)</p>
                    <script src="https://selarstaging.co/embed/v1/embed.js" data-product="716128d761"></script>
                </div>
                @endverbatim
            </div>
        </section>
    </main>

    <x-site.footer />
</x-layouts.app>

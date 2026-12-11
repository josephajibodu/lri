{{-- The dashboard greeting for staff who can't see the sales figures. --}}
<x-filament-widgets::widget>
    <x-filament::section>
        <div style="display: flex; flex-direction: column; gap: 1rem;">
            <div>
                <h2 style="margin: 0; font-size: 1.25rem; font-weight: 700;">Welcome, {{ $name }}</h2>
                <p style="margin: 0.25rem 0 0; opacity: 0.7;">Thanks for helping out at Let’s Run Ibadan.</p>
            </div>

            @if ($canUseDesk)
                <p style="margin: 0;">At the event you’ll find tickets and hand out headsets at the headset desk. The check-in scanner lets you scan the QR code on someone’s ticket.</p>
                <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
                    <x-filament::button tag="a" :href="$deskUrl" icon="heroicon-o-ticket">Open the headset desk</x-filament::button>
                    <x-filament::button tag="a" :href="$scannerUrl" icon="heroicon-o-qr-code" color="gray">Check-in scanner</x-filament::button>
                </div>
            @elseif ($deskStillHidden)
                <p style="margin: 0;">You’re on the headset desk team. The desk isn’t open yet: an organiser will switch it on before the event, and a button to it will show up right here.</p>
            @else
                <p style="margin: 0;">Use the menu to get to the parts of the admin your role gives you.</p>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

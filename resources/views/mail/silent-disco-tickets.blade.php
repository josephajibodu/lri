@php($several = $tickets->count() > 1)
<x-mail::message :preheader="'Your QR code, and how check-in works. See you at Black Nile from 4 PM.'" :banner-url="$bannerUrl" :banner-alt="$eventName">
<x-mail::eyebrow :accent="$accent">Today · Check-in 4 to 5 PM</x-mail::eyebrow>

# Today’s the day, {{ $firstName }}.

The **{{ $eventName }}** is tonight. Here’s your {{ $several ? 'tickets' : 'ticket' }} again, so {{ $several ? 'they’re' : 'it’s' }} easy to find at the desk.

<x-mail::ticket-pass :event-name="$eventName" :details="$details" :ticket="$ownTicket" :message="$ownTicket?->exists ? ($message ?? null) : null" :label="$ownTicket ? 'Admit one' : $tickets->count().' tickets'" :accent="$accent" :gradient="$gradient" />

@if ($several)
### All your tickets

<x-mail::ticket-codes :tickets="$tickets" :accent="$accent" :holders="true" />

@endif
<x-mail::button :url="$ticketUrl" :accent="$accent" :gradient="$gradient">
{{ $several ? 'Open my tickets' : 'Open my ticket' }}
</x-mail::button>

### How check-in works

1. Get to Black Nile, 23 Aare Avenue, Old Bodija, between 4 and 5 PM. [Get directions →]({{ $directionsUrl }})
2. Go to the check-in desk and show your QR code. If it won’t scan, just give them your ticket code.
3. Collect your headset. It’s one per ticket, and every headset goes back to the desk before you leave.

@if ($several)
### Got tickets for friends?

Each friend checks in with their own ticket. Tap **Open my tickets** to see them all, and for each friend’s ticket either:

- **Type details:** add your friend’s name and email, and we email them their own ticket with its QR code.
- **Send link:** share the ticket’s link with them, so they fill in their own name and email.

Or simply send each friend their ticket code from the list above. They can check in with the code alone.

<x-mail::panel>
Sorting your friends’ tickets out before you arrive gets everyone in faster.@if ($unnamedTickets > 0) {{ $unnamedTickets === 1 ? 'The ticket with no name yet' : 'Tickets with no name yet' }} can still be filled in at the desk.@endif
</x-mail::panel>

@endif
<x-mail::note>Wear something bright or reflective, and bring a charged phone and a water bottle.@if ($helpUrl) Stuck? [Message us on WhatsApp]({{ $helpUrl }}).@endif</x-mail::note>

@if ($channels)
<x-mail::channels :channels="$channels" :accent="$accent" />

@endif
<x-mail::sign-off :tagline="$tagline" />
</x-mail::message>

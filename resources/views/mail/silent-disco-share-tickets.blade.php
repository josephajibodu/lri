<x-mail::message :preheader="'You got '.$tickets->count().' tickets. Here are three quick ways to get each one to its friend.'" :banner-url="$bannerUrl" :banner-alt="$eventName">
<x-mail::eyebrow :accent="$accent">Your {{ $tickets->count() }} tickets</x-mail::eyebrow>

# Have your friends got their tickets, {{ $firstName }}?

We noticed you got **{{ $tickets->count() }} tickets** for the **{{ $eventName }}**. Every friend needs their own ticket to check in, so here’s how to get each one to the right person. It takes a minute.

### Your tickets

<x-mail::ticket-codes :tickets="$tickets" :accent="$accent" :holders="true" />

### Three ways to share them

1. **Send them the code.** The easiest way: copy a ticket code from the list above and send it to your friend on WhatsApp or by text. They give that code at the check-in desk, and they’re in.
2. **Add their name and email yourself.** Tap **Open my tickets** below, then **Type details** next to a ticket. Enter your friend’s name and email, and we email them their own ticket with its QR code, so they can check in by themselves.
3. **Send them a link.** On the same page, tap **Send link** next to a ticket and share the link with your friend. They fill in their own name and email to get their ticket.

<x-mail::button :url="$ticketUrl" :accent="$accent" :gradient="$gradient">
Open my tickets
</x-mail::button>

<x-mail::panel>
One ticket gets one person in, with one headset. @if ($unnamedTickets > 0){{ $unnamedTickets === 1 ? 'The ticket with no name yet' : 'The '.$unnamedTickets.' tickets with no name yet' }} can still be filled in at the desk, but sorting them out now gets everyone in faster.@endif
</x-mail::panel>

<x-mail::note>Already shared them? You’re all set, and you can ignore this email.@if ($helpUrl) Stuck? [Message us on WhatsApp]({{ $helpUrl }}).@endif</x-mail::note>

@if ($channels)
<x-mail::channels :channels="$channels" :accent="$accent" />

@endif
<x-mail::sign-off :tagline="$tagline" />
</x-mail::message>

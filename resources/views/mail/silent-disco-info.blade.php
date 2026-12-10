<x-mail::message :preheader="'Check in between 4 and 5 PM at Black Nile, Old Bodija. Here’s everything else you need for Friday.'" :banner-url="$bannerUrl" :banner-alt="$eventName">
<x-mail::eyebrow :accent="$accent">Final info · Friday 11 December</x-mail::eyebrow>

# See you Friday, {{ $firstName }}.

The **{{ $eventName }}** is almost here, and here’s everything you need for the night.

A quick reminder: this isn’t a race. It’s a brisk walk and gentle jog that we do together, with music in your ears, so every pace is welcome.

### Your {{ $tickets->count() === 1 ? 'ticket' : 'tickets' }}

<x-mail::ticket-codes :tickets="$tickets" :accent="$accent" :numbered="$tickets->count() > 1" :holders="$tickets->count() > 1" />

Show {{ $tickets->count() === 1 ? 'your ticket’s' : 'each ticket’s' }} QR code at the check-in desk to collect {{ $tickets->count() === 1 ? 'your headset' : 'the headsets' }}. It’s one headset per ticket.

<x-mail::button :url="$ticketUrl" :accent="$accent" :gradient="$gradient">
{{ $tickets->count() === 1 ? 'Open my ticket' : 'Open my tickets' }}
</x-mail::button>

@if ($unnamedTickets > 0)
<x-mail::panel>
{{ $unnamedTickets === 1 ? 'One of your tickets has' : $unnamedTickets.' of your tickets have' }} no name yet. Each person collects their own headset, so tap **Open my tickets** above to add your friends’ names and emails. Or just send each friend their ticket code, and they show it at the check-in desk.
</x-mail::panel>

@endif
### Where and when

<x-mail::details :rows="$details" />

Aim to arrive before 5 PM, so you have time to check in, collect your headset, settle in and join the warm-up before we move.

[Get directions to Black Nile →]({{ $directionsUrl }})

### The route

About **3.7 km**, one loop through the quiet streets of Old Bodija that starts and finishes at Black Nile:

1. Out along Aare Avenue, past Foodco
2. Right onto Secretariat Road
3. Right onto Awolowo Avenue, then across to Osuntokun Avenue
4. Back along Alago Road onto Aare Avenue, and home to Black Nile

[See the route on Google Maps →]({{ $routeUrl }})

Pacers lead the way and sweepers stay at the back, so nobody gets left behind. There’s water on the route.

### The rave at the finish

We finish right where we started. Back at Black Nile the party keeps going, with music, dancing, games and a few surprises we’re keeping for the night. Keep your headset on.

### What to wear

- Comfortable activewear and trainers you can walk and jog in
- Something reflective or brightly coloured, since we’ll be moving through the city in the evening. Neon and glow are very welcome.

### What to bring

- Your ticket, ready to show (the button above opens it)
- A fully charged phone
- A water bottle
- Your energy and good vibes

### Good to know

**Do I need to be a runner?**<br>
Not at all. It’s open to everyone, whatever your fitness or running experience.

**How fast will we go?**<br>
A brisk walk to a gentle jog, so everyone can keep up comfortably. No pressure, no competition, just music, movement and good people.

**Can I come alone?**<br>
Of course. Come solo, with friends or with your running crew. You don’t need to know anyone. That’s what community is for.

**How do I get my headset?**<br>
At the check-in desk from 4 PM, once your ticket is checked. Every headset must be returned before you leave.

**Can a friend without a ticket come?**<br>
The run is free to join, but headsets are only for ticket holders. Tickets are still on sale while headsets last: [get one here]({{ $ticketsPageUrl }}).

<x-mail::panel>
Stay safe: we’re moving through the city in the evening, so stay with the group, follow the pacers and crew, and take care at junctions. Feeling unwell? Step aside and tell the nearest crew member.@if ($helpUrl) Questions before Friday? [Message us on WhatsApp]({{ $helpUrl }}).@endif
</x-mail::panel>

@if ($channels)
<x-mail::channels :channels="$channels" :accent="$accent" />

@endif
<x-mail::sign-off :tagline="$tagline" />
</x-mail::message>

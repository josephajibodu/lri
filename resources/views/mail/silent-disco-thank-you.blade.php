<x-mail::message :preheader="'Our very first Silent Disco Run sold out, and it only happened because you showed up. Thank you.'" :banner-url="$bannerUrl" :banner-alt="$eventName">
<x-mail::eyebrow :accent="$accent">Thank you · Sold out</x-mail::eyebrow>

# Ibadan, we did it, {{ $firstName }}!

Our very first **{{ $eventName }}** sold out. Incredible energy, unforgettable memories, and none of it would have happened without you.

What started as an idea became something truly special. You got a ticket, showed up, and danced, walked and ran your way through Bodija with us. Thank you for bringing your energy.

### To everyone who made it happen

A big thank you to our sponsors, partners, collaborators, media partners and volunteers, and to the team who worked tirelessly behind the scenes. Thank you for believing in what we’re building and helping us bring it to life. We don’t take your support for granted.

[See our thank-you post on Instagram →]({{ $thankYouPostUrl }})

### Share your moments

Got photos or videos from the night? Post them and tag **@letsrunibadan** so the whole city can see how Let’s Run Ibadan showed up.

<x-mail::button :url="$instagramUrl" :accent="$accent" :gradient="$gradient">
Follow us on Instagram
</x-mail::button>

### This is only the beginning

Friday was a beautiful reminder of what happens when a community comes together, and we’re proud of what we’re building in Ibadan. If you enjoyed moving with us, come run on a Saturday morning: our tribe runs are free, every pace is welcome, and they start at 6:30 AM across the city.

[Find a Saturday run near you →]({{ $homeUrl }})

<x-mail::panel>
**Silent Disco Run 2.0?** 👀 Keep an eye on your inbox and our Instagram. You’ll be among the first to hear.
</x-mail::panel>

From all of us at Let’s Run Ibadan, **thank you!** 🫶🏾

<x-mail::sign-off :tagline="config('lri.site.slogan')" />
</x-mail::message>

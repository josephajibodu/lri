<?php

use App\Mail\Broadcasts\SilentDiscoInfo;
use App\Mail\Broadcasts\SilentDiscoShareTickets;
use App\Mail\Broadcasts\SilentDiscoTickets;

return [

    /*
    |--------------------------------------------------------------------------
    | Site and Search
    |--------------------------------------------------------------------------
    |
    | How the club appears in search results, link previews and the
    | structured data search engines read. Keep the title under about
    | 60 characters and the description under about 125.
    |
    */

    'site' => [
        'name' => "Let's Run Ibadan",
        'alternate_name' => 'LRI',
        'title' => 'Let’s Run Ibadan | Free Run Club in Ibadan, Oyo State',
        'description' => 'A free Saturday run club in Ibadan for every pace. 6:30 AM runs from 5 km, with five tribes across the city.',
        'slogan' => 'Everyone. Every pace. One community.',
        'locality' => 'Ibadan',
        'region' => 'Oyo State',
        'country' => 'NG',
    ],

    /*
    |--------------------------------------------------------------------------
    | Next Community Run
    |--------------------------------------------------------------------------
    |
    | The run shown in the top bar and the countdown card on the home page.
    | Update these values when the next community run is announced. The
    | start time is read in the given timezone (Ibadan is Africa/Lagos).
    | For a run where each tribe starts from its own meeting point, leave
    | address and map_url null and the card links to the tribes instead.
    | With repeats_weekly on, once a run has started the page shows the
    | same time a week later, so starts_at only needs changing to move it.
    |
    */

    'next_run' => [
        'title' => 'Saturday Tribe Run',
        'starts_at' => '2026-11-07 06:30',
        'timezone' => 'Africa/Lagos',
        'repeats_weekly' => true,
        'venue' => 'Your tribe’s meeting point',
        'address' => null,
        'map_url' => null,
        'note' => 'Every tribe runs 5 km and up from home. Your tribe posts the route in its group.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Tribes
    |--------------------------------------------------------------------------
    |
    | The local crews members run with. Used wherever a member picks
    | their home tribe, such as the birthday form.
    |
    */

    'tribes' => [
        'Akobo',
        'Bodija',
        'Eleyele',
        'UI',
        'Oluyole / Akala',
    ],

    /*
    |--------------------------------------------------------------------------
    | Akobo Barracks Registration
    |--------------------------------------------------------------------------
    |
    | Adekunle Fajuyi Cantonment (Akobo Barracks) asks every runner to fill
    | its paper permit form. Members fill it online and organisers print the
    | forms and drop them off. The work lines are the same for every runner,
    | so they are printed from here rather than asked on the form. The fee
    | and deadline are shown on the form; set the deadline to null to hide it.
    |
    | The registration is switched off for now: its pages answer "not found"
    | and it is hidden from the admin. Saved registrations are kept. Set
    | BARRACKS_REGISTRATION_OPEN=true to bring it back.
    |
    */

    'barracks_registration' => [
        'open' => (bool) env('BARRACKS_REGISTRATION_OPEN', false),
        'cantonment' => 'Adekunle Fajuyi Cantonment',
        'fee' => '₦2,000',
        'deadline' => 'Friday',
        'work_activity' => "Recreational running with Let's Run Ibadan (Akobo tribe)",
        'place_of_work' => 'Sports Centre',
        'start_of_work' => 'Saturdays, 6:30 AM',
        'end_of_work' => '9:00 AM',
    ],

    /*
    |--------------------------------------------------------------------------
    | Headset Desk
    |--------------------------------------------------------------------------
    |
    | The desk is hidden for now: only super admins can see it, whatever a
    | role has ticked. Set HEADSET_DESK_OPEN=true to give it back to every
    | role with "Headset desk" ticked.
    |
    | It's also read-only until check-in opens: tickets can be looked up,
    | but no headset can be handed out and no name changed there. Set
    | HEADSET_DESK_CHECK_IN_OPEN=true on the day to let the desk work.
    |
    | The check-in scanner at /check-in follows both: the same people can
    | open it, and until check-in opens it checks tickets without marking
    | anyone as let in.
    |
    */

    'headset_desk' => [
        'open' => (bool) env('HEADSET_DESK_OPEN', false),
        'check_in_open' => (bool) env('HEADSET_DESK_CHECK_IN_OPEN', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Silent Disco Run
    |--------------------------------------------------------------------------
    |
    | The night run with wireless headsets: everyone runs on one of three
    | DJ channels, then the run ends in a rave. Until the date is fixed,
    | leave starts_at null and the page shows the date window instead.
    | The home page features the run, with the poster (a path under
    | the R2 bucket, portrait 4:5), until it starts. The ticket emails lead with
    | email_banner (a path in the bucket, about 5:4, fading at the bottom into
    | the email's background, #0B0A10). They colour the ticket's top band and
    | the button with email_gradient (a CSS gradient; it needs to carry white
    | text), the small labels with email_accent, and close on the tagline.
    | Each channel only has a colour: what it plays stays a surprise until
    | the night.
    |
    | Tickets are sold on the page itself: the ticket card takes orders while
    | a "disco-run" ticket type is on sale and at least one way to pay is
    | switched on (see the ticket_types and payment_channels tables). The
    | price here is only the marketing line used on the home page and flyer.
    |
    */

    'disco_run' => [
        'title' => 'Ibadan Silent Disco Run',
        'starts_at' => '2026-12-11 18:00',
        'timezone' => 'Africa/Lagos',
        'date_window' => 'First two weeks of December',
        'distance' => '5 km',
        'venue' => 'Bodija, Ibadan',
        'price' => '₦10,000',
        'price_note' => 'Includes silent disco headphones',
        'poster' => 'images/disco-run/flyer.jpg',
        'email_banner' => 'images/disco-run/email-hero.jpg',
        'email_accent' => '#FF6B57',
        'email_gradient' => 'linear-gradient(100deg, #6A0F85 0%, #E30163 58%, #F7503E 100%)',
        'tagline' => 'One night. One vibe. Endless memories.',
        'includes' => [
            'A wireless LED headset for the night',
            'Three live DJ channels to switch between',
            'Pacers and sweepers so nobody is left behind',
            'Water on the route',
            'The rave at the finish',
        ],
        'channels' => [
            ['tone' => 'coral'],
            ['tone' => 'green'],
            ['tone' => 'sky'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Event Emails
    |--------------------------------------------------------------------------
    |
    | Emails organisers send to a whole group at once, from Marketing > Event
    | emails. Each is a class implementing App\Mail\Broadcasts\Broadcast.
    | List a new one here and deploy, and it shows up there and in the mail
    | previews. Each address gets each email once.
    |
    */

    'broadcasts' => [
        SilentDiscoInfo::class,
        SilentDiscoTickets::class,
        SilentDiscoShareTickets::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Logins
    |--------------------------------------------------------------------------
    |
    | default_admin is the first login, a super admin made by AdminUserSeeder.
    | With no password set here, the seeder makes one and shows it once.
    | admin_invitations is how long an emailed invitation's link works, and
    | the timezone its expiry is shown in. Sending one again gives it a new
    | link and the full time again.
    |
    */

    'default_admin' => [
        'email' => env('DEFAULT_ADMIN_EMAIL', 'joseph@gmail.com'),
        'password' => env('DEFAULT_ADMIN_PASSWORD'),
    ],

    'admin_invitations' => [
        'lifetime_hours' => 24,
        'timezone' => 'Africa/Lagos',
    ],

    /*
    |--------------------------------------------------------------------------
    | Community Links
    |--------------------------------------------------------------------------
    */

    'links' => [
        'instagram' => 'https://www.instagram.com/letsrunibadan/',
        'tiktok' => 'https://www.tiktok.com/@lri.letsrunibadan',
        'strava' => 'https://www.strava.com/clubs/1955817',
        'member_form' => 'https://docs.google.com/forms/d/e/1FAIpQLScBqAfuSOLlA2YSUpJ9XBdNeo9MVbmwh1gQWNr8z_BMtIb1QA/viewform',
        'run_the_elements' => 'https://www.runtheelements.com/',
    ],

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Chat
    |--------------------------------------------------------------------------
    |
    | The chat button in the corner of every public page, which opens a
    | WhatsApp chat with this number. Write the number in full with the
    | country code (234...); spaces and a leading + are fine. Leave it empty
    | to hide the button. The message is filled in for the visitor, who can
    | change it before sending. The note pops up next to the button after
    | this many seconds, once per visit, until the visitor closes it.
    |
    */

    'whatsapp_chat' => [
        'number' => preg_replace('/\D+/', '', (string) env('WHATSAPP_CHAT_NUMBER')),
        'message' => 'Hi Let’s Run Ibadan, I need some help.',
        'note_after_seconds' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Instagram Highlights
    |--------------------------------------------------------------------------
    |
    | Public posts and reels from @letsrunibadan shown in the scrolling
    | Instagram section on the home page, in this order. Paste the post's
    | link from Instagram's "Copy link". Leave the list empty to hide it.
    |
    */

    'instagram_posts' => [
        'https://www.instagram.com/p/DZGD_DFDkOe/',
        'https://www.instagram.com/p/DfPguYwjCyf/',
        'https://www.instagram.com/reel/DfPFIpiOZ2t/',
        'https://www.instagram.com/reel/DfNOY9kMrQF/',
        'https://www.instagram.com/p/DfMirsbCFD8/',
        'https://www.instagram.com/p/DfK-6moDpzV/',
        'https://www.instagram.com/reel/DfK614su9p5/',
        'https://www.instagram.com/p/DfKdOldjCid/',
        'https://www.instagram.com/p/DfKEg9-jGRq/',
        'https://www.instagram.com/reel/De_gkvvuSsW/',
    ],

    /*
    |--------------------------------------------------------------------------
    | Founders
    |--------------------------------------------------------------------------
    |
    | The people who started the club and the story so far, shown on the
    | founders page in this order. A photo is a path in the R2 bucket, such as
    | images/founders/name.jpg (portrait, about 4:5); leave it null to show
    | the founder's initials instead. Facts and links are label => value
    | pairs and can be left empty. The tribe can be null, and a blank line
    | in a bio starts a new paragraph. Milestones run oldest first.
    |
    | PLACEHOLDER: the first two milestones below are stand-ins until the
    | real dates arrive.
    |
    */

    'founders' => [
        'founded' => '2025',

        'people' => [
            [
                'name' => 'Nancy Damhindi',
                'role' => 'Co-founder',
                'tribe' => null,
                'photo' => 'images/founders/nancy.jpg',
                'quote' => 'I started running alone, but I wanted to create a space where no one had to. A community where people can show up as they are, find their pace, build meaningful connections and discover that running is so much better together.',
                'bio' => "Nancy Damhindi is the Co-Founder of Let’s Run Ibadan, a passionate runner, lawyer, yoga instructor and community builder with a love for health, wellness and meaningful connections.\n\nInspired by her own running journey, she co-founded LRI to make running more accessible, social and enjoyable, creating a welcoming space where people can connect, grow and find their pace together.\n\nShe plays an active role in shaping the community’s goals, establishing partnerships and creating experiences that keep people moving and connected.",
                'facts' => [],
                'links' => [],
            ],
            [
                'name' => 'Priscilla Adedeji',
                'role' => 'Co-founder',
                'tribe' => 'Oluyole / Akala',
                'photo' => 'images/founders/priscilla.jpg',
                'quote' => 'We didn’t just set out to build a running club. We wanted to create a community where everyone feels they belong, where every pace matters, and where people inspire each other to become better versions of themselves.',
                'bio' => "Priscilla is the Co-Founder of Let’s Run Ibadan, a passionate runner, community builder and advocate for health, wellness and meaningful connections.\n\nWhat began as a shared vision to bring people together through running has grown into a thriving community that encourages movement, friendship and personal growth.\n\nWith a passion for creating experiences that bring people together, Priscilla plays an active role in shaping LRI’s vision, building partnerships, organising events and creating a culture where everyone feels welcome, supported and motivated to keep showing up.",
                'facts' => [
                    'Saturday pace' => '6:35 /km',
                    'Favourite route' => 'Akala Express',
                ],
                'links' => [],
            ],
        ],

        'milestones' => [
            [
                'date' => 'Placeholder date',
                'title' => 'The first run',
                'text' => 'Placeholder. Where the first run started, how far it went and how many people turned up.',
            ],
            [
                'date' => 'Placeholder date',
                'title' => 'Five tribes',
                'text' => 'Placeholder. When Akobo, Bodija, Eleyele, UI and Oluyole / Akala became tribes so members could run close to home.',
            ],
            [
                'date' => 'Aug 2026',
                'title' => 'Ring Road loop',
                'text' => 'Every tribe ran the Ring Road loop together from The Law Hub.',
            ],
            [
                'date' => 'Sep 2026',
                'title' => 'Bodija 10K',
                'text' => 'A 10K and a 5K from Pasta Express, Osuntokun, then a community hangout.',
            ],
            [
                'date' => 'Oct 2026',
                'title' => 'Breast Cancer Awareness Run',
                'text' => 'Every tribe together at The Law Hub, running for a cause.',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pace Setters
    |--------------------------------------------------------------------------
    |
    | The club's leaders, shown on the pace setters page. Each person's group
    | is "Club-wide" for leaders of the whole club, or one of the tribes
    | above; the page shows Club-wide first, then the tribes in order, and
    | hides any group with nobody in it. A photo is a path in the R2 bucket,
    | such as images/pace-setters/name.jpg (portrait, about 4:5); leave it
    | null to show initials. Instagram is the handle without the @, or null.
    | Group lines are optional one-liners shown under each group's name.
    |
    | PLACEHOLDER: every person below is a stand-in until the real names,
    | roles, photos and handles arrive.
    |
    */

    'pace_setters' => [
        'groups' => [
            'Club-wide' => 'Lead the community runs, plan the hangouts and keep all five tribes moving together.',
            'Akobo' => 'Saturday mornings from the Barracks gate.',
            'Bodija' => 'Loops past Bodija Market, Sango and the Secretariat.',
            'Eleyele' => 'The west side tribe.',
            'UI' => 'Home of the Thursday track session.',
            'Oluyole / Akala' => 'The south side, carpools included.',
        ],

        'people' => [
            [
                'name' => 'Leader A',
                'role' => 'Club captain',
                'group' => 'Club-wide',
                'bio' => 'Placeholder line. What they look after across the club.',
                'photo' => null,
                'instagram' => null,
            ],
            [
                'name' => 'Leader B',
                'role' => 'Run director',
                'group' => 'Club-wide',
                'bio' => 'Placeholder line. What they look after across the club.',
                'photo' => null,
                'instagram' => null,
            ],
            [
                'name' => 'Leader C',
                'role' => 'Community lead',
                'group' => 'Club-wide',
                'bio' => 'Placeholder line. What they look after across the club.',
                'photo' => null,
                'instagram' => null,
            ],
            [
                'name' => 'Leader D',
                'role' => 'Tribe lead',
                'group' => 'Akobo',
                'bio' => 'Placeholder line. One sentence on how they lead the tribe.',
                'photo' => null,
                'instagram' => null,
            ],
            [
                'name' => 'Leader E',
                'role' => 'Pacer',
                'group' => 'Akobo',
                'bio' => 'Placeholder line. One sentence on how they lead the tribe.',
                'photo' => null,
                'instagram' => null,
            ],
            [
                'name' => 'Leader F',
                'role' => 'Sweeper',
                'group' => 'Akobo',
                'bio' => 'Placeholder line. One sentence on how they lead the tribe.',
                'photo' => null,
                'instagram' => null,
            ],
            [
                'name' => 'Leader G',
                'role' => 'Tribe lead',
                'group' => 'Bodija',
                'bio' => 'Placeholder line. One sentence on how they lead the tribe.',
                'photo' => null,
                'instagram' => null,
            ],
            [
                'name' => 'Leader H',
                'role' => 'Pacer',
                'group' => 'Bodija',
                'bio' => 'Placeholder line. One sentence on how they lead the tribe.',
                'photo' => null,
                'instagram' => null,
            ],
            [
                'name' => 'Leader I',
                'role' => 'Tribe lead',
                'group' => 'UI',
                'bio' => 'Placeholder line. One sentence on how they lead the tribe.',
                'photo' => null,
                'instagram' => null,
            ],
            [
                'name' => 'Leader J',
                'role' => 'Track coach',
                'group' => 'UI',
                'bio' => 'Placeholder line. One sentence on how they lead the tribe.',
                'photo' => null,
                'instagram' => null,
            ],
            [
                'name' => 'Leader K',
                'role' => 'Pacer',
                'group' => 'UI',
                'bio' => 'Placeholder line. One sentence on how they lead the tribe.',
                'photo' => null,
                'instagram' => null,
            ],
            [
                'name' => 'Leader L',
                'role' => 'Tribe lead',
                'group' => 'Oluyole / Akala',
                'bio' => 'Placeholder line. One sentence on how they lead the tribe.',
                'photo' => null,
                'instagram' => null,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Selar Product Widgets (test page)
    |--------------------------------------------------------------------------
    |
    | Selar products drawn by Selar's embed widget on /selar-widgets, a test
    | page that only exists locally (routes/web.php). Each variant draws one
    | card: its product, layout and button. Locally the script is the one the
    | Selar dashboard's snippet gives out (selar.test, which serves the frontend).
    |
    */

    'selar_embed' => [
        'script' => env('SELAR_EMBED_SCRIPT', env('APP_ENV') === 'local'
            ? 'https://selar.test/embed/v1/embed.js'
            : 'https://selar.co/embed/v1/embed.js'),

        'variants' => [
            ['group' => 'Ticket', 'label' => 'Go to checkout', 'product' => '945354', 'layout' => 'full', 'action' => 'checkout'],
            ['group' => 'Ticket', 'label' => 'Add to cart', 'product' => '945354', 'layout' => 'full', 'action' => 'cart'],
            ['group' => 'Ticket', 'label' => 'Buy button only', 'product' => '945354', 'layout' => 'basic', 'action' => 'checkout'],
            ['group' => 'Physical (variants)', 'label' => 'Go to checkout', 'product' => 'u1lk', 'layout' => 'full', 'action' => 'checkout'],
            ['group' => 'Physical (variants)', 'label' => 'Add to cart', 'product' => 'u1lk', 'layout' => 'full', 'action' => 'cart'],
            ['group' => 'Booking', 'label' => 'Go to checkout', 'product' => '213c8y6316', 'layout' => 'full', 'action' => 'checkout'],
            ['group' => 'Booking', 'label' => 'Add to cart', 'product' => '213c8y6316', 'layout' => 'classic', 'action' => 'cart'],
            ['group' => 'Booking', 'label' => 'Buy button only', 'product' => '213c8y6316', 'layout' => 'basic', 'action' => 'checkout'],
            ['group' => 'Subscription', 'label' => '2 plans: Go to checkout', 'product' => '2woz', 'layout' => 'full', 'action' => 'checkout'],
            ['group' => 'Subscription', 'label' => '2 plans: Add to cart', 'product' => '2woz', 'layout' => 'classic', 'action' => 'cart'],
            ['group' => 'Subscription', 'label' => '1 plan, 23 payments: Buy button only', 'product' => '7948w7', 'layout' => 'basic', 'action' => 'cart'],
            ['group' => 'Flexible plan', 'label' => '1 plan, min $1,000: Add to cart', 'product' => '44xl', 'layout' => 'full', 'action' => 'cart'],
            ['group' => 'Flexible plan', 'label' => '3 plans: Go to checkout', 'product' => 'n1m8', 'layout' => 'classic', 'action' => 'checkout'],
            ['group' => 'Community', 'label' => '3 tiers, trial on Monthly: Add to cart', 'product' => 'e33x85j7nk', 'layout' => 'classic', 'action' => 'cart'],
            ['group' => 'Community', 'label' => '3 tiers: Full card, goes to checkout', 'product' => 'e33x85j7nk', 'layout' => 'full', 'action' => 'cart'],
            ['group' => 'Community', 'label' => '1 tier: Add to cart', 'product' => '3j5y938631', 'layout' => 'full', 'action' => 'cart'],
        ],
    ],

];

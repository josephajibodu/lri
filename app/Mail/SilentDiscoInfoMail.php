<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The final info before the Silent Disco Run, sent to everyone with a ticket from Marketing > Event emails: their
 * ticket codes, where and when to arrive, the route, the rave at the finish, what to wear and bring, and the FAQs.
 * The event's schedule is left out on purpose.
 */
class SilentDiscoInfoMail extends DiscoRunHolderMail
{
    /**
     * The turns of the loop, in order, between leaving the venue and coming back to it.
     *
     * @var list<string>
     */
    public const RouteStops = ['Secretariat Road, Bodija, Ibadan', 'Awolowo Avenue, Bodija, Ibadan', 'Osuntokun Avenue, Bodija, Ibadan', 'Alago Road, Bodija, Ibadan'];

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Friday’s Silent Disco Run: where to be, what to wear, and the route',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.silent-disco-info',
            with: [
                ...$this->sharedData(),
                'details' => [
                    'When' => 'Friday 11 December',
                    'Arrive' => '4:00 to 5:00 PM',
                    'Where' => self::Venue,
                ],
                'routeUrl' => 'https://www.google.com/maps/dir/?'.http_build_query([
                    'api' => 1,
                    'origin' => self::Venue,
                    'destination' => self::Venue,
                    'waypoints' => implode('|', self::RouteStops),
                    'travelmode' => 'walking',
                ]),
                'ticketsPageUrl' => route('disco-run').'#tickets',
            ],
        );
    }
}

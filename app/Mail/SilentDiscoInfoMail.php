<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Support\PersonName;
use App\Support\SiteAsset;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The final info before the Silent Disco Run, sent to everyone with a ticket from Marketing > Event emails: their
 * ticket codes, where and when to arrive, the route, the rave at the finish, what to wear and bring, and the FAQs.
 * The event's schedule is left out on purpose.
 */
class SilentDiscoInfoMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 5;

    /**
     * Seconds to wait before each retry.
     *
     * @var list<int>
     */
    public array $backoff = [60, 300, 900, 3600];

    /**
     * Where the event is, as Google Maps finds it.
     */
    public const Venue = 'Black Nile, 23 Aare Avenue, Old Bodija, Ibadan';

    /**
     * The turns of the loop, in order, between leaving the venue and coming back to it.
     *
     * @var list<string>
     */
    public const RouteStops = ['Secretariat Road, Bodija, Ibadan', 'Awolowo Avenue, Bodija, Ibadan', 'Osuntokun Avenue, Bodija, Ibadan', 'Alago Road, Bodija, Ibadan'];

    /**
     * @param  Collection<int, Ticket>  $tickets  The tickets this person holds or looks after as the buyer.
     */
    public function __construct(public string $name, public Collection $tickets) {}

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
        $event = config('lri.disco_run');
        $first = $this->tickets->first();

        return new Content(
            markdown: 'mail.silent-disco-info',
            with: [
                'eventName' => $event['title'],
                'firstName' => Str::before(PersonName::forEmail($this->name), ' '),
                'bannerUrl' => filled($event['email_banner'] ?? null) ? SiteAsset::url($event['email_banner']) : null,
                'accent' => $event['email_accent'] ?? null,
                'gradient' => $event['email_gradient'] ?? null,
                'tagline' => $event['tagline'] ?? null,
                'channels' => $event['channels'] ?? [],
                'unnamedTickets' => $this->tickets->reject->isNamed()->count(),
                'ticketUrl' => $this->ticketUrl($first),
                'details' => [
                    'When' => 'Friday 11 December',
                    'Arrive' => '4:00 to 5:00 PM',
                    'Where' => self::Venue,
                ],
                'directionsUrl' => 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => self::Venue]),
                'routeUrl' => 'https://www.google.com/maps/dir/?'.http_build_query([
                    'api' => 1,
                    'origin' => self::Venue,
                    'destination' => self::Venue,
                    'waypoints' => implode('|', self::RouteStops),
                    'travelmode' => 'walking',
                ]),
                'ticketsPageUrl' => route('disco-run').'#tickets',
                'helpUrl' => filled(config('lri.whatsapp_chat.number')) ? 'https://wa.me/'.config('lri.whatsapp_chat.number') : null,
            ],
        );
    }

    /**
     * Where the button goes: the one ticket's own page, or the buyer's receipt when they look after several. A sample
     * ticket in the mail preview isn't saved, so its button opens the event page instead of a missing ticket.
     */
    private function ticketUrl(?Ticket $ticket): string
    {
        return match (true) {
            $ticket === null || ! $ticket->exists => route('disco-run'),
            $this->tickets->count() === 1 => $ticket->claimUrl(),
            default => $ticket->order->receiptUrl(),
        };
    }
}

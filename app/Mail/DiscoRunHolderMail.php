<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Support\PersonName;
use App\Support\SiteAsset;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * An event email to one Disco Run ticket holder about the tickets they hold or look after (see TicketHolderBroadcast).
 * It holds what those emails share: the event's look, the venue and the link to their tickets.
 */
abstract class DiscoRunHolderMail extends Mailable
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
     * @param  Collection<int, Ticket>  $tickets  The tickets this person holds or looks after as the buyer.
     */
    public function __construct(public string $name, public Collection $tickets) {}

    /**
     * What every one of these emails gives its view.
     *
     * @return array<string, mixed>
     */
    protected function sharedData(): array
    {
        $event = config('lri.disco_run');

        return [
            'eventName' => $event['title'],
            'firstName' => Str::before(PersonName::forEmail($this->name), ' '),
            'bannerUrl' => filled($event['email_banner'] ?? null) ? SiteAsset::url($event['email_banner']) : null,
            'accent' => $event['email_accent'] ?? null,
            'gradient' => $event['email_gradient'] ?? null,
            'tagline' => $event['tagline'] ?? null,
            'channels' => $event['channels'] ?? [],
            'unnamedTickets' => $this->tickets->reject->isNamed()->count(),
            'ticketUrl' => $this->ticketUrl(),
            'directionsUrl' => 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => self::Venue]),
            'helpUrl' => filled(config('lri.whatsapp_chat.number')) ? 'https://wa.me/'.config('lri.whatsapp_chat.number') : null,
        ];
    }

    /**
     * Where the button goes: the one ticket's own page, or the buyer's receipt when they look after several. A sample
     * ticket in the mail preview isn't saved, so its button opens the event page instead of a missing ticket.
     */
    private function ticketUrl(): string
    {
        $ticket = $this->tickets->first();

        return match (true) {
            $ticket === null || ! $ticket->exists => route('disco-run'),
            $this->tickets->count() === 1 => $ticket->claimUrl(),
            default => $ticket->order->receiptUrl(),
        };
    }
}

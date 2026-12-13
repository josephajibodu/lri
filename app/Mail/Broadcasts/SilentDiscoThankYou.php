<?php

namespace App\Mail\Broadcasts;

use App\Mail\SilentDiscoThankYouMail;
use Illuminate\Mail\Mailable;

/**
 * The thank-you after the Silent Disco Run, for everyone with a ticket.
 */
class SilentDiscoThankYou extends TicketHolderBroadcast
{
    public function key(): string
    {
        return 'silent-disco-thank-you';
    }

    public function name(): string
    {
        return 'Silent Disco Run: thank you';
    }

    public function description(): string
    {
        return 'For after the run: a thank-you to everyone who got a ticket for our sold-out first edition, from the “We did it, Ibadan!” Instagram post, with thanks to our partners, an invite to the free Saturday runs and a hint at Silent Disco Run 2.0.';
    }

    public function mailFor(BroadcastRecipient $recipient): Mailable
    {
        return new SilentDiscoThankYouMail($recipient->name ?? '', $recipient->tickets);
    }
}

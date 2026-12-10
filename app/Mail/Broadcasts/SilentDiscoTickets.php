<?php

namespace App\Mail\Broadcasts;

use App\Mail\SilentDiscoTicketsMail;
use Illuminate\Mail\Mailable;

/**
 * Everyone's tickets again on the morning of the Silent Disco Run, with how check-in works.
 */
class SilentDiscoTickets extends TicketHolderBroadcast
{
    public function key(): string
    {
        return 'silent-disco-tickets';
    }

    public function name(): string
    {
        return 'Silent Disco Run: tickets for today';
    }

    public function description(): string
    {
        return 'For the morning of the run: each person’s ticket and QR code again, how check-in works, and for people with several tickets, how to name them or send each friend their link or code.';
    }

    public function mailFor(BroadcastRecipient $recipient): Mailable
    {
        return new SilentDiscoTicketsMail($recipient->name ?? '', $recipient->tickets);
    }
}

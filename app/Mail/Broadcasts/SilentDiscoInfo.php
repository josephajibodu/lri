<?php

namespace App\Mail\Broadcasts;

use App\Mail\SilentDiscoInfoMail;
use Illuminate\Mail\Mailable;

/**
 * The final info before the Silent Disco Run, for everyone with a ticket.
 */
class SilentDiscoInfo extends TicketHolderBroadcast
{
    public function key(): string
    {
        return 'silent-disco-info';
    }

    public function name(): string
    {
        return 'Silent Disco Run: final info';
    }

    public function description(): string
    {
        return 'Everything ticket holders need for Friday: their ticket codes, arriving between 4 and 5 PM at Black Nile, the route, the rave at the finish, what to wear and bring, and the FAQs.';
    }

    public function mailFor(BroadcastRecipient $recipient): Mailable
    {
        return new SilentDiscoInfoMail($recipient->name ?? '', $recipient->tickets);
    }
}

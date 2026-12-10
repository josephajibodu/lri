<?php

namespace App\Mail;

use App\Models\Ticket;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The tickets again on the morning of the Silent Disco Run, sent from Marketing > Event emails: the person's own
 * ticket with its QR code, every code they look after, how check-in works, and for buyers with several tickets, how
 * to get each one to its friend.
 */
class SilentDiscoTicketsMail extends DiscoRunHolderMail
{
    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Today’s the day: your Silent Disco Run '.($this->tickets->count() === 1 ? 'ticket' : 'tickets').' and how check-in works',
        );
    }

    /**
     * Get the message content definition. The ticket with the big QR code is the person's own: the one named for them.
     * A buyer whose own ticket has no name yet gets the list of codes without one.
     */
    public function content(): Content
    {
        $ownTicket = $this->tickets->first(fn (Ticket $ticket): bool => $ticket->isNamed() && ($this->tickets->count() === 1 || $ticket->isBuyers()));

        return new Content(
            markdown: 'mail.silent-disco-tickets',
            with: [
                ...$this->sharedData(),
                'ownTicket' => $ownTicket,
                'details' => [
                    'When' => 'Today, Friday 11 December',
                    'Arrive' => '4:00 to 5:00 PM',
                    'Where' => 'Black Nile, Old Bodija',
                ],
            ],
        );
    }
}

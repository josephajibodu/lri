<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Asks a buyer with several Silent Disco Run tickets whether their friends have theirs yet, sent from Marketing >
 * Event emails. It lists every ticket with who it's for, and the three ways to pass one on.
 */
class SilentDiscoShareTicketsMail extends DiscoRunHolderMail
{
    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Have your friends got their Silent Disco Run tickets?',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.silent-disco-share-tickets',
            with: $this->sharedData(),
        );
    }
}

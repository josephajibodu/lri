<?php

namespace App\Mail\Broadcasts;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;

/**
 * An email organisers send to a whole group at once from Marketing > Event emails, such as the final info before the
 * run. To add one, implement this (or extend TicketHolderBroadcast to reach everyone with a ticket), list the class
 * in config('lri.broadcasts'), and deploy: it shows up on that page, ready to preview, test and send, and in the mail
 * previews. Each address gets it once (see BroadcastSend).
 */
interface Broadcast
{
    /**
     * A short name that never changes once sent, since it's how sends are recorded, such as 'silent-disco-info'.
     */
    public function key(): string;

    /**
     * What organisers call it, such as "Silent Disco Run: final info".
     */
    public function name(): string;

    /**
     * Who gets it and what it's for, in a sentence, shown to organisers before they send.
     */
    public function description(): string;

    /**
     * Everyone it should go to right now, one per email address.
     *
     * @return Collection<int, BroadcastRecipient>
     */
    public function recipients(): Collection;

    /**
     * Someone made up, built in memory, to preview the email with when there's nobody real to show it for.
     */
    public function sampleRecipient(): BroadcastRecipient;

    /**
     * The email for one recipient.
     */
    public function mailFor(BroadcastRecipient $recipient): Mailable;
}

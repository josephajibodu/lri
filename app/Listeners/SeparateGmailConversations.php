<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Str;

/**
 * Give every email a reference no other email has, in the X-Entity-Ref-ID header. Gmail groups emails with the same
 * subject into one conversation and folds away whatever the newer one repeats behind "•••", so a resent ticket can
 * arrive looking almost empty. With a different reference each time, Gmail keeps each email apart and shows it in
 * full. Gmail doesn't document this header, but bulk senders rely on it for exactly this.
 */
class SeparateGmailConversations
{
    /**
     * Handle the event.
     */
    public function handle(MessageSending $event): void
    {
        $headers = $event->message->getHeaders();

        $headers->remove('X-Entity-Ref-ID');
        $headers->addTextHeader('X-Entity-Ref-ID', (string) Str::uuid());
    }
}

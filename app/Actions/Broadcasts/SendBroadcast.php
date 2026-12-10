<?php

namespace App\Actions\Broadcasts;

use App\Mail\Broadcasts\Broadcast;
use App\Mail\Broadcasts\BroadcastRecipient;
use App\Models\BroadcastSend;
use App\Support\AdminActivity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/**
 * Send an event email to everyone it should reach who hasn't had it yet, or a test copy to one organiser.
 */
class SendBroadcast
{
    /**
     * The recipients who haven't had this email yet.
     *
     * @return Collection<int, BroadcastRecipient>
     */
    public function waiting(Broadcast $broadcast): Collection
    {
        $sent = BroadcastSend::query()->where('broadcast', $broadcast->key())->pluck('email')->map(fn (string $email): string => mb_strtolower($email))->flip();

        return $broadcast->recipients()->reject(fn (BroadcastRecipient $recipient): bool => $sent->has($recipient->key()))->values();
    }

    /**
     * Queue the email for everyone waiting for it, and return how many it went to. Each address is claimed with a
     * row first, so two organisers pressing send at once can't email anyone twice.
     */
    public function handle(Broadcast $broadcast): int
    {
        $sent = $this->waiting($broadcast)->filter(function (BroadcastRecipient $recipient) use ($broadcast): bool {
            try {
                BroadcastSend::query()->create(['broadcast' => $broadcast->key(), 'email' => $recipient->key(), 'sent_by' => auth()->id()]);
            } catch (UniqueConstraintViolationException) {
                return false;
            }

            Mail::to($recipient->email, $recipient->name)->queue($broadcast->mailFor($recipient));

            return true;
        })->count();

        if ($sent > 0) {
            AdminActivity::record("Sent the event email “{$broadcast->name()}” to {$sent} ".str('person')->plural($sent));
        }

        return $sent;
    }

    /**
     * Queue the real email for one of its recipients, even if they've had it already, such as to resend a lost copy
     * or to check a fix in a real inbox. It's marked as sent to them, so a later send to everyone skips them. Returns
     * false when the address isn't one of the email's recipients.
     */
    public function sendToOne(Broadcast $broadcast, string $email): bool
    {
        $recipient = $broadcast->recipients()->first(fn (BroadcastRecipient $recipient): bool => $recipient->key() === mb_strtolower($email));

        if ($recipient === null) {
            return false;
        }

        BroadcastSend::query()->firstOrCreate(['broadcast' => $broadcast->key(), 'email' => $recipient->key()], ['sent_by' => auth()->id()]);

        Mail::to($recipient->email, $recipient->name)->queue($broadcast->mailFor($recipient));

        AdminActivity::record("Sent the event email “{$broadcast->name()}” to {$recipient->email}");

        return true;
    }

    /**
     * Send a test copy to one address, filled in for a made-up recipient so no real person's ticket link leaves in
     * it. It's sent straight away rather than queued, and isn't recorded, so that address still gets the real one.
     */
    public function sendTest(Broadcast $broadcast, string $email): void
    {
        Mail::to($email)->send($broadcast->mailFor($broadcast->sampleRecipient()));

        AdminActivity::record("Sent a test of the event email “{$broadcast->name()}” to {$email}");
    }
}

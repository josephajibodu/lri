<?php

namespace App\Actions\Tickets;

use App\Enums\TicketScanResult;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Record a ticket's headset as handed back, from the check-out side of the headset scanner. Only a ticket that was
 * given a headset can return one, and only once. Whether its order is still paid doesn't matter: a headset that's out
 * is always taken back.
 */
class ReturnHeadset
{
    public function handle(Ticket $ticket, User $staff): TicketScanResult
    {
        return DB::transaction(function () use ($ticket, $staff): TicketScanResult {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            if (! $locked->isCollected()) {
                return TicketScanResult::NoHeadsetGiven;
            }

            if ($locked->isReturned()) {
                return TicketScanResult::AlreadyReturned;
            }

            $locked->update(['returned_at' => now(), 'returned_by' => $staff->id]);

            return TicketScanResult::HeadsetReturned;
        });
    }
}

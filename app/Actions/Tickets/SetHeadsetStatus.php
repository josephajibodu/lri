<?php

namespace App\Actions\Tickets;

use App\Enums\HeadsetStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Set a ticket's headset status by hand, for a super admin putting a mistake right at the headset desk. It skips the
 * scanner's and desk's rules, but keeps any time already recorded: only a step the ticket hadn't reached is stamped
 * with now and the super admin's name, and a step it no longer has is cleared.
 */
class SetHeadsetStatus
{
    public function handle(Ticket $ticket, HeadsetStatus $status, User $superAdmin): Ticket
    {
        return DB::transaction(function () use ($ticket, $status, $superAdmin): Ticket {
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            $given = $status === HeadsetStatus::NotGiven
                ? ['checked_in_at' => null, 'checked_in_by' => null]
                : ($locked->isCollected() ? [] : ['checked_in_at' => now(), 'checked_in_by' => $superAdmin->id]);

            $returned = $status === HeadsetStatus::Returned
                ? ($locked->isReturned() ? [] : ['returned_at' => now(), 'returned_by' => $superAdmin->id])
                : ['returned_at' => null, 'returned_by' => null];

            $locked->update([...$given, ...$returned]);

            return $locked;
        });
    }
}

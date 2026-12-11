<?php

namespace App\Actions\Tickets;

use App\Enums\TicketScanResult;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Check a ticket scanned on the check-in side of the headset scanner and, if it's good, record its headset as given.
 * It follows the headset desk's rules: only a paid, named ticket gets a headset, and only one. The ticket row is
 * locked, so two people scanning the same QR code at once can't both hand one over.
 *
 * Until check-in opens for the ticket's type, a good ticket is reported as valid but nothing is recorded, so the
 * scanner can be tried out on real tickets without using them up.
 */
class GiveHeadsetOnScan
{
    public function handle(Ticket $ticket, User $staff, bool $recordHandOver): TicketScanResult
    {
        return DB::transaction(function () use ($ticket, $staff, $recordHandOver): TicketScanResult {
            $locked = Ticket::query()->with('order')->lockForUpdate()->findOrFail($ticket->id);

            if ($locked->isCollected()) {
                return TicketScanResult::AlreadyGiven;
            }

            $result = TicketScanResult::forOrderStatus($locked->order->status);

            if (! $result->isValid()) {
                return $result;
            }

            if (! $locked->isNamed()) {
                return TicketScanResult::NotNamed;
            }

            if (! $recordHandOver) {
                return TicketScanResult::ValidPractice;
            }

            $locked->update(['checked_in_at' => now(), 'checked_in_by' => $staff->id]);

            return TicketScanResult::HeadsetGiven;
        });
    }
}

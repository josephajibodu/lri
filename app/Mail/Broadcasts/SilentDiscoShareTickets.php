<?php

namespace App\Mail\Broadcasts;

use App\Enums\OrderStatus;
use App\Mail\SilentDiscoShareTicketsMail;
use App\Models\Ticket;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;

/**
 * A nudge to buyers who got several Silent Disco Run tickets in one order: have your friends got theirs? It shows the
 * three ways to pass a ticket on: send the code, type in the friend's details, or send the ticket's link.
 */
class SilentDiscoShareTickets extends TicketHolderBroadcast
{
    public function key(): string
    {
        return 'silent-disco-share-tickets';
    }

    public function name(): string
    {
        return 'Silent Disco Run: share your extra tickets';
    }

    public function description(): string
    {
        return 'For buyers who got more than one ticket in an order and still have a ticket with no name on it: a reminder to get each ticket to its friend, by sending the code, typing in the friend’s name and email, or sending the ticket’s link.';
    }

    /**
     * Each buyer once, with the tickets from their orders of two or more. Buyers whose tickets all have names already
     * are left out, since their friends have theirs.
     *
     * @return Collection<int, BroadcastRecipient>
     */
    public function recipients(): Collection
    {
        return Ticket::query()
            ->whereHas('order', fn ($query) => $query->where('status', OrderStatus::Paid)->where('quantity', '>', 1))
            ->whereHas('ticketType', fn ($query) => $query->where('event', $this->event))
            ->with(['order', 'ticketType'])
            ->oldest('id')
            ->get()
            ->groupBy(fn (Ticket $ticket): string => mb_strtolower($ticket->order->buyer_email))
            ->filter(fn (Collection $tickets): bool => $tickets->contains(fn (Ticket $ticket): bool => ! $ticket->isNamed()))
            ->map(fn (Collection $tickets): BroadcastRecipient => new BroadcastRecipient(
                email: $tickets->first()->order->buyer_email,
                name: $tickets->first()->order->buyer_name,
                tickets: $tickets->values(),
            ))
            ->values();
    }

    public function mailFor(BroadcastRecipient $recipient): Mailable
    {
        return new SilentDiscoShareTicketsMail($recipient->name ?? '', $recipient->tickets);
    }
}

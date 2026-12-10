<?php

namespace App\Mail\Broadcasts;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Support\Collection;

/**
 * An event email for everyone holding a working ticket to one event. A named ticket goes to its holder. A ticket with
 * no name yet goes to its buyer, who looks after it. Someone with several tickets gets one email listing them all.
 * Tickets from refunded, disputed or test orders don't count.
 */
abstract class TicketHolderBroadcast implements Broadcast
{
    /**
     * The event whose ticket holders get the email, as the ticket types name it.
     */
    protected string $event = 'disco-run';

    /**
     * @return Collection<int, BroadcastRecipient>
     */
    public function recipients(): Collection
    {
        return Ticket::query()
            ->whereHas('order', fn ($query) => $query->where('status', OrderStatus::Paid))
            ->whereHas('ticketType', fn ($query) => $query->where('event', $this->event))
            ->with(['order', 'ticketType'])
            ->oldest('id')
            ->get()
            ->groupBy(fn (Ticket $ticket): string => mb_strtolower($ticket->holder_email ?: $ticket->order->buyer_email))
            ->map(function (Collection $tickets): BroadcastRecipient {
                $first = $tickets->first();
                $named = $first->isNamed();

                return new BroadcastRecipient(
                    email: $named ? $first->holder_email : $first->order->buyer_email,
                    name: $named ? $first->holder_name : $first->order->buyer_name,
                    tickets: $tickets->values(),
                );
            })
            ->values();
    }

    public function sampleRecipient(): BroadcastRecipient
    {
        $ticketType = new TicketType(['event' => $this->event, 'name' => 'Standard ticket', 'price' => 1_000_000, 'currency' => 'NGN']);
        $order = (new Order(['reference' => 'LRI-7K3Q9P', 'buyer_name' => 'Ada Bello', 'buyer_email' => 'ada@example.com', 'quantity' => 2]))
            ->forceFill(['status' => OrderStatus::Paid, 'receipt_token' => 'sampleReceiptToken0000000000000'])
            ->setRelation('ticketType', $ticketType);

        $tickets = collect([['7K3Q-9PXM', 'Ada Bello', 'ada@example.com'], ['H4TW-2NRC', null, null]])
            ->map(fn (array $ticket): Ticket => (new Ticket(['code' => $ticket[0], 'holder_name' => $ticket[1], 'holder_email' => $ticket[2]]))
                ->forceFill(['claim_token' => 'sampleTicketToken'.$ticket[0]])
                ->setRelation('order', $order)
                ->setRelation('ticketType', $ticketType));

        return new BroadcastRecipient('ada@example.com', 'Ada Bello', $tickets);
    }
}

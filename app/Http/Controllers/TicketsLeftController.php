<?php

namespace App\Http\Controllers;

use App\Models\TicketType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketsLeftController extends Controller
{
    /**
     * How many tickets the ticket form can offer right now, for a page left open while others buy. The form checks
     * every few seconds and lowers its highest number to match, so nobody picks more than are left. Placing the order
     * still counts again, with the ticket type locked, and has the last word.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['ticket_type' => ['required', 'string', Rule::exists('ticket_types', 'slug')]]);

        $ticketType = TicketType::query()->onSale()->where('slug', $validated['ticket_type'])->first();

        return response()
            ->json([
                'max_quantity' => $ticketType?->maxQuantity() ?? 0,
                'tickets_left' => $ticketType === null ? 0 : $ticketType->ticketsLeft(),
            ])
            ->header('Cache-Control', 'no-store');
    }
}

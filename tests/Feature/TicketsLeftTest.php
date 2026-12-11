<?php

use App\Models\Order;
use App\Models\TicketType;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the ticket form learns how many tickets it can still offer, counting paid orders and open holds', function () {
    $ticketType = TicketType::factory()->limitedTo(10)->create(['slug' => 'disco-run-standard', 'max_per_order' => 10]);
    Order::factory()->for($ticketType)->paid()->create(['quantity' => 3]);
    Order::factory()->for($ticketType)->create(['quantity' => 1, 'expires_at' => now()->addMinutes(5)]);

    $this->getJson(route('tickets.left', ['ticket_type' => 'disco-run-standard']))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertExactJson(['max_quantity' => 6, 'tickets_left' => 6]);
});

test('tickets held by an order that wasn’t paid in time are offered again', function () {
    $ticketType = TicketType::factory()->limitedTo(4)->create(['slug' => 'disco-run-standard', 'max_per_order' => 10]);
    Order::factory()->for($ticketType)->create(['quantity' => 4, 'expires_at' => now()->addMinutes(5)]);

    $this->getJson(route('tickets.left', ['ticket_type' => 'disco-run-standard']))
        ->assertJson(['max_quantity' => 0, 'tickets_left' => 0]);

    $this->travel(6)->minutes();

    $this->getJson(route('tickets.left', ['ticket_type' => 'disco-run-standard']))
        ->assertJson(['max_quantity' => 4, 'tickets_left' => 4]);
});

test('the per-order limit still caps the number while plenty of tickets are left', function () {
    TicketType::factory()->create(['slug' => 'disco-run-standard', 'capacity' => null, 'max_per_order' => 10]);

    $this->getJson(route('tickets.left', ['ticket_type' => 'disco-run-standard']))
        ->assertExactJson(['max_quantity' => 10, 'tickets_left' => null]);
});

test('a ticket taken off sale offers nothing', function () {
    TicketType::factory()->limitedTo(50)->inactive()->create(['slug' => 'disco-run-standard']);

    $this->getJson(route('tickets.left', ['ticket_type' => 'disco-run-standard']))
        ->assertExactJson(['max_quantity' => 0, 'tickets_left' => 0]);
});

test('asking about a ticket that doesn’t exist is refused', function () {
    $this->getJson(route('tickets.left', ['ticket_type' => 'no-such-ticket']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ticket_type');
});

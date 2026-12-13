<?php

use App\Enums\AdminPermission;
use App\Enums\OrderStatus;
use App\Filament\Pages\EventEmails;
use App\Mail\SilentDiscoInfoMail;
use App\Mail\SilentDiscoShareTicketsMail;
use App\Mail\SilentDiscoThankYouMail;
use App\Mail\SilentDiscoTicketsMail;
use App\Models\BroadcastSend;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();

    $this->ticketType = TicketType::factory()->create();
    $this->organiser = User::factory()->withPermissions(AdminPermission::SendEventEmails)->create();
});

function eventEmailsPage(): Testable
{
    test()->actingAs(test()->organiser);

    return Livewire::test(EventEmails::class);
}

/**
 * A paid order with its tickets, named as given (null leaves a ticket without a name).
 *
 * @param  list<array{0: string, 1: string}|null>  $holders
 */
function orderWithTickets(string $buyerEmail, array $holders, OrderStatus $status = OrderStatus::Paid): Order
{
    $order = Order::factory()->paid()->for(test()->ticketType)->create(['buyer_email' => $buyerEmail, 'buyer_name' => 'Buyer '.$buyerEmail, 'quantity' => count($holders), 'status' => $status]);

    foreach ($holders as $holder) {
        Ticket::factory()->for($order)->create(['ticket_type_id' => test()->ticketType->id, 'holder_name' => $holder[0] ?? null, 'holder_email' => $holder[1] ?? null]);
    }

    return $order;
}

test('only people whose roles include it can open the event emails page', function () {
    $this->get('/admin/event-emails')->assertRedirect('/admin/login');

    $this->actingAs(User::factory()->withPermissions(AdminPermission::ManageOrders)->create())
        ->get('/admin/event-emails')
        ->assertForbidden();

    $this->actingAs($this->organiser)->get('/admin/event-emails')->assertOk()->assertSeeText('Silent Disco Run: final info');
});

test('sending reaches each ticket holder once, with unnamed tickets going to their buyer, and skips refunded and test orders', function () {
    orderWithTickets('ada@example.com', [['Ada Bello', 'ada@example.com'], ['Tunde Okafor', 'tunde@example.com'], null]);
    orderWithTickets('kemi@example.com', [['Kemi Ade', 'Kemi@Example.com']]);
    orderWithTickets('kemi@example.com', [['Kemi Ade', 'kemi@example.com']]);
    orderWithTickets('refunded@example.com', [['Refunded Person', 'refunded@example.com']], OrderStatus::Refunded);
    orderWithTickets('test@example.com', [['Test Person', 'test@example.com']], OrderStatus::TestPayment);

    eventEmailsPage()->callTableAction('send', 'silent-disco-info')->assertNotified('On its way to 3 people');

    Mail::assertQueued(SilentDiscoInfoMail::class, 3);
    Mail::assertQueued(SilentDiscoInfoMail::class, fn (SilentDiscoInfoMail $mail): bool => $mail->hasTo('ada@example.com') && $mail->tickets->count() === 2);
    Mail::assertQueued(SilentDiscoInfoMail::class, fn (SilentDiscoInfoMail $mail): bool => $mail->hasTo('tunde@example.com') && $mail->tickets->count() === 1);
    Mail::assertQueued(SilentDiscoInfoMail::class, fn (SilentDiscoInfoMail $mail): bool => $mail->hasTo('Kemi@Example.com') && $mail->tickets->count() === 2);
    expect(BroadcastSend::query()->where('broadcast', 'silent-disco-info')->pluck('email')->sort()->values()->all())
        ->toBe(['ada@example.com', 'kemi@example.com', 'tunde@example.com']);
    $this->assertDatabaseHas('activity_log', ['causer_id' => $this->organiser->id, 'description' => 'Sent the event email “Silent Disco Run: final info” to 3 people']);
});

test('sending again only reaches people who got a ticket since', function () {
    orderWithTickets('ada@example.com', [['Ada Bello', 'ada@example.com']]);
    eventEmailsPage()->callTableAction('send', 'silent-disco-info');

    orderWithTickets('bisi@example.com', [['Bisi Lawal', 'bisi@example.com']]);
    Mail::fake();

    eventEmailsPage()->callTableAction('send', 'silent-disco-info')->assertNotified('On its way to 1 person');

    Mail::assertQueued(SilentDiscoInfoMail::class, 1);
    Mail::assertQueued(SilentDiscoInfoMail::class, fn (SilentDiscoInfoMail $mail): bool => $mail->hasTo('bisi@example.com'));
});

test('a test copy goes to the organiser for a made-up ticket holder and is not counted as sent', function () {
    orderWithTickets('ada@example.com', [['Ada Bello', 'ada@example.com']]);

    eventEmailsPage()
        ->callTableAction('sendTest', 'silent-disco-info', data: ['email' => 'organiser@example.com'])
        ->assertNotified('Test sent to organiser@example.com');

    Mail::assertSent(SilentDiscoInfoMail::class, fn (SilentDiscoInfoMail $mail): bool => $mail->hasTo('organiser@example.com') && $mail->tickets->every(fn (Ticket $ticket): bool => ! $ticket->exists));
    Mail::assertNothingQueued();
    expect(BroadcastSend::query()->count())->toBe(0);
});

test('the email shows the holder their ticket codes, arrival time, venue and route, but not the schedule', function () {
    $order = orderWithTickets('ada@example.com', [['Ada Bello', 'ada@example.com'], null]);

    $html = (new SilentDiscoInfoMail('Ada Bello', $order->tickets))->render();

    expect($html)
        ->toContain('See you Friday, Ada.')
        ->toContain($order->tickets[0]->code)
        ->toContain($order->tickets[1]->code)
        ->toContain('4:00 to 5:00 PM')
        ->toContain('Black Nile, 23 Aare Avenue, Old Bodija, Ibadan')
        ->toContain('Osuntokun Avenue')
        ->toContain('One of your tickets has no name yet')
        ->toContain(e($order->receiptUrl()))
        ->not->toContain('Warm-up and group stretch')
        ->not->toContain('6:15');
});

test('the event email is in the mail previews', function () {
    $this->get('/mail-previews/silent-disco-info/render')
        ->assertOk()
        ->assertSeeText('See you Friday, Ada.')
        ->assertSeeText('7K3Q-9PXM');
});

test('the preview shows the email for a made-up ticket holder', function () {
    eventEmailsPage()
        ->mountTableAction('preview', 'silent-disco-info')
        ->assertMountedActionModalSee(['Friday’s Silent Disco Run: where to be, what to wear, and the route', '7K3Q-9PXM']);
});

test('the tickets email can be sent to every ticket holder from the same page', function () {
    orderWithTickets('ada@example.com', [['Ada Bello', 'ada@example.com'], null]);

    eventEmailsPage()->callTableAction('send', 'silent-disco-tickets')->assertNotified('On its way to 1 person');

    Mail::assertQueued(SilentDiscoTicketsMail::class, fn (SilentDiscoTicketsMail $mail): bool => $mail->hasTo('ada@example.com') && $mail->tickets->count() === 2);
    expect(BroadcastSend::query()->where('broadcast', 'silent-disco-tickets')->count())->toBe(1);
});

test('the tickets email gives a single holder their QR code and how to check in, without the friends guide', function () {
    $order = orderWithTickets('tunde@example.com', [['Tunde Okafor', 'tunde@example.com']]);
    $ticket = $order->tickets->first();

    $html = (new SilentDiscoTicketsMail('Tunde Okafor', $order->tickets))->render();

    expect($html)
        ->toContain('Today’s the day, Tunde.')
        ->toContain('QR code for ticket '.$ticket->code)
        ->toContain('How check-in works')
        ->toContain('just give them your ticket code')
        ->toContain(e($ticket->claimUrl()))
        ->not->toContain('Got tickets for friends?');
});

test('the tickets email shows a buyer with several tickets every code and how to get each one to a friend', function () {
    $order = orderWithTickets('ada@example.com', [['Ada Bello', 'ada@example.com'], ['Tunde Okafor', 'tunde@example.com'], null]);

    $html = (new SilentDiscoTicketsMail('Ada Bello', $order->tickets))->render();

    expect($html)
        ->toContain('QR code for ticket '.$order->tickets[0]->code)
        ->toContain($order->tickets[1]->code)
        ->toContain($order->tickets[2]->code)
        ->toContain('Got tickets for friends?')
        ->toContain('Type details')
        ->toContain('Send link')
        ->toContain('They can check in with the code alone')
        ->toContain('The ticket with no name yet can still be filled in at the desk')
        ->toContain(e($order->receiptUrl()));
});

test('the tickets email is in the mail previews', function () {
    $this->get('/mail-previews/silent-disco-tickets/render')
        ->assertOk()
        ->assertSeeText('Today’s the day, Ada.')
        ->assertSeeText('H4TW-2NRC');
});

test('an organiser can send the real email again to one person who already had it, and only to them', function () {
    orderWithTickets('ada@example.com', [['Ada Bello', 'ada@example.com']]);
    orderWithTickets('kemi@example.com', [['Kemi Ade', 'kemi@example.com']]);
    eventEmailsPage()->callTableAction('send', 'silent-disco-info');
    Mail::fake();

    eventEmailsPage()
        ->callTableAction('sendToOne', 'silent-disco-info', data: ['email' => 'ada@example.com'])
        ->assertHasNoTableActionErrors()
        ->assertNotified('On its way to ada@example.com');

    Mail::assertQueued(SilentDiscoInfoMail::class, 1);
    Mail::assertQueued(SilentDiscoInfoMail::class, fn (SilentDiscoInfoMail $mail): bool => $mail->hasTo('ada@example.com') && $mail->tickets->count() === 1);
    expect(BroadcastSend::query()->where('broadcast', 'silent-disco-info')->count())->toBe(2);
    $this->assertDatabaseHas('activity_log', ['causer_id' => $this->organiser->id, 'description' => 'Sent the event email “Silent Disco Run: final info” to ada@example.com']);
});

test('sending to one person who hadn’t had it yet counts them as sent, and refuses anyone not on the list', function () {
    orderWithTickets('ada@example.com', [['Ada Bello', 'ada@example.com']]);
    orderWithTickets('refunded@example.com', [['Refunded Person', 'refunded@example.com']], OrderStatus::Refunded);

    eventEmailsPage()->callTableAction('sendToOne', 'silent-disco-info', data: ['email' => 'ada@example.com']);
    expect(BroadcastSend::query()->where('broadcast', 'silent-disco-info')->pluck('email')->all())->toBe(['ada@example.com']);

    eventEmailsPage()->callTableAction('sendToOne', 'silent-disco-info', data: ['email' => 'refunded@example.com']);

    Mail::assertQueued(SilentDiscoInfoMail::class, 1);
});

test('the share-your-tickets email goes once to each buyer with several tickets in an order and one still without a name', function () {
    orderWithTickets('ada@example.com', [['Ada Bello', 'ada@example.com'], null]);
    orderWithTickets('Ada@Example.com', [null, null]);
    orderWithTickets('done@example.com', [['Done Buyer', 'done@example.com'], ['Tunde Okafor', 'tunde@example.com']]);
    orderWithTickets('single@example.com', [null]);
    orderWithTickets('refunded@example.com', [null, null], OrderStatus::Refunded);
    orderWithTickets('test@example.com', [null, null], OrderStatus::TestPayment);

    eventEmailsPage()->callTableAction('send', 'silent-disco-share-tickets')->assertNotified('On its way to 1 person');

    Mail::assertQueued(SilentDiscoShareTicketsMail::class, 1);
    Mail::assertQueued(SilentDiscoShareTicketsMail::class, fn (SilentDiscoShareTicketsMail $mail): bool => $mail->hasTo('ada@example.com') && $mail->tickets->count() === 4);
});

test('the share-your-tickets email lists every ticket and the three ways to pass one on', function () {
    $order = orderWithTickets('ada@example.com', [['Ada Bello', 'ada@example.com'], ['Tunde Okafor', 'tunde@example.com'], null]);

    $html = (new SilentDiscoShareTicketsMail('Ada Bello', $order->tickets))->render();

    expect($html)
        ->toContain('Have your friends got their tickets, Ada?')
        ->toContain('3 tickets')
        ->toContain($order->tickets[0]->code)
        ->toContain($order->tickets[1]->code)
        ->toContain($order->tickets[2]->code)
        ->toContain('Tunde Okafor')
        ->toContain('Send them the code.')
        ->toContain('Type details')
        ->toContain('Send link')
        ->toContain('The ticket with no name yet can still be filled in at the desk')
        ->toContain(e($order->receiptUrl()));
});

test('the share-your-tickets email is in the mail previews', function () {
    $this->get('/mail-previews/silent-disco-share-tickets/render')
        ->assertOk()
        ->assertSeeText('Have your friends got their tickets, Ada?')
        ->assertSeeText('H4TW-2NRC');
});

test('the thank-you reaches every ticket holder once and thanks them by name with the Instagram post', function () {
    orderWithTickets('ada@example.com', [['Ada Bello', 'ada@example.com'], null]);
    orderWithTickets('refunded@example.com', [['Refunded Person', 'refunded@example.com']], OrderStatus::Refunded);

    eventEmailsPage()->callTableAction('send', 'silent-disco-thank-you')->assertNotified('On its way to 1 person');

    Mail::assertQueued(SilentDiscoThankYouMail::class, 1);
    Mail::assertQueued(SilentDiscoThankYouMail::class, fn (SilentDiscoThankYouMail $mail): bool => $mail->hasTo('ada@example.com'));

    $order = Order::query()->where('buyer_email', 'ada@example.com')->first();

    expect((new SilentDiscoThankYouMail('Ada Bello', $order->tickets))->render())
        ->toContain('Ibadan, we did it, Ada!')
        ->toContain(SilentDiscoThankYouMail::ThankYouPostUrl)
        ->toContain('images/disco-run/thank-you-hero.jpg')
        ->not->toContain('Your headset, your call');
});

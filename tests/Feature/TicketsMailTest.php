<?php

use App\Mail\TicketsMail;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\SentMessage;

uses(RefreshDatabase::class);

test('the tickets email gives each ticket code, the event and a link to the receipt', function () {
    config()->set('lri.disco_run.title', 'Ibadan Silent Disco Run');
    config()->set('lri.disco_run.starts_at', '2026-12-11 18:00');
    config()->set('lri.disco_run.venue', 'Bodija, Ibadan');

    $order = Order::factory()->paid()->for(TicketType::factory()->state(['event' => 'disco-run']))
        ->create(['buyer_name' => 'Ada Bello', 'quantity' => 2, 'unit_price' => 1_000_000, 'amount' => 2_000_000]);
    $tickets = Ticket::factory()->count(2)->for($order)->create(['ticket_type_id' => $order->ticket_type_id]);

    $mail = new TicketsMail($order->load('tickets'));

    $mail->assertHasSubject("Your Ibadan Silent Disco Run tickets · {$order->reference}")
        ->assertSeeInHtml('You’re in, Ada.')
        ->assertSeeInHtml($tickets[0]->code)
        ->assertSeeInHtml($tickets[1]->code)
        ->assertSeeInText('Friday 11 December, 6:00 PM')
        ->assertSeeInText('Bodija, Ibadan')
        ->assertSeeInText("Ticket 1: {$tickets[0]->code}")
        ->assertSeeInText("Ticket 2: {$tickets[1]->code}")
        ->assertSeeInText('2 × ₦10,000 = ₦20,000')
        ->assertSeeInHtml(e($order->receiptUrl()), false);
});

test('the tickets email leads with the event poster instead of the logo, in the event’s colours from the config', function () {
    config()->set('lri.disco_run.title', 'Ibadan Silent Disco Run');
    config()->set('lri.disco_run.email_banner', 'images/disco-run/email-hero.jpg');
    config()->set('lri.disco_run.email_accent', '#123456');
    config()->set('lri.disco_run.email_gradient', 'linear-gradient(90deg, #111111, #222222)');

    $order = Order::factory()->paid()->for(TicketType::factory()->state(['event' => 'disco-run']))
        ->create(['quantity' => 2]);
    Ticket::factory()->count(2)->for($order)->create(['ticket_type_id' => $order->ticket_type_id]);

    $mail = new TicketsMail($order->load('tickets'));

    $mail->assertSeeInHtml(asset('images/lri-logo-on-dark.png'))
        ->assertSeeInHtml('alt="Let\'s Run Ibadan"', false)
        ->assertDontSeeInHtml('class="logo"', false)
        ->assertSeeInHtml(asset('images/disco-run/email-hero.jpg'))
        ->assertSeeInHtml('alt="Ibadan Silent Disco Run"', false)
        ->assertSeeInHtml('border-right: 1px dashed #123456', false)
        ->assertSeeInHtml('background-image: linear-gradient(90deg, #111111, #222222)', false)
        ->assertSeeInHtml('Your ticket codes and receipt for the Ibadan Silent Disco Run.');
});

test('the tickets email loads its poster and logo from the R2 bucket', function () {
    config()->set('filesystems.disks.r2.url', 'https://assets.example.com');
    config()->set('lri.disco_run.email_banner', 'images/disco-run/email-hero.jpg');

    $order = Order::factory()->paid()->for(TicketType::factory()->state(['event' => 'disco-run']))
        ->create(['quantity' => 1]);
    Ticket::factory()->for($order)->create(['ticket_type_id' => $order->ticket_type_id]);

    (new TicketsMail($order->load('tickets')))
        ->assertSeeInHtml('https://assets.example.com/images/disco-run/email-hero.jpg')
        ->assertSeeInHtml('https://assets.example.com/images/lri-logo-on-dark.png');
});

test('the tickets email sums up the event’s channels and closes on its tagline', function () {
    config()->set('lri.disco_run.tagline', 'One night only.');
    config()->set('lri.disco_run.channels', [
        ['tone' => 'green'],
        ['tone' => 'no-such-tone'],
    ]);

    $order = Order::factory()->paid()->for(TicketType::factory()->state(['event' => 'disco-run']))->create();
    Ticket::factory()->for($order)->create(['ticket_type_id' => $order->ticket_type_id]);

    $mail = new TicketsMail($order->load('tickets'));

    $mail->assertSeeInHtml('2 channels. 2 vibes.')
        ->assertSeeInHtml('border-top: 3px solid #39E58C', false)
        ->assertSeeInHtml('One night only.')
        ->assertSeeInText('2 channels. 2 vibes. Your headset, your call.')
        ->assertSeeInText('One night only.');
});

test('the tickets email falls back to the ticket name and club colours when the event has no details', function () {
    $order = Order::factory()->paid()->for(TicketType::factory()->state(['event' => 'no-such-event', 'name' => 'Community Run ticket']))
        ->create(['quantity' => 2]);
    Ticket::factory()->count(2)->for($order)->create(['ticket_type_id' => $order->ticket_type_id]);

    $mail = new TicketsMail($order->load('tickets'));

    $mail->assertSeeInHtml('Your ticket codes and receipt for the Community Run ticket.')
        ->assertSeeInHtml('border-right: 1px dashed #FFB000', false)
        ->assertDontSeeInHtml('class="banner"', false)
        ->assertSeeInHtml('class="logo"', false)
        ->assertDontSeeInHtml('background-image', false)
        ->assertDontSeeInHtml('vibes.')
        ->assertDontSeeInHtml('Admit one')
        ->assertDontSeeInText('When:')
        ->assertDontSeeInText('Where:');
});

test('each email sent carries its own reference, so Gmail keeps repeat copies in separate conversations', function () {
    config()->set('mail.default', 'array');
    $order = Order::factory()->paid()->for(TicketType::factory()->state(['event' => 'disco-run']))->create(['quantity' => 1]);
    Ticket::factory()->for($order)->create(['ticket_type_id' => $order->ticket_type_id]);

    Mail::to('ada@example.com')->send(new TicketsMail($order->load('tickets')));
    Mail::to('ada@example.com')->send(new TicketsMail($order->load('tickets')));

    $references = app('mailer')->getSymfonyTransport()->messages()
        ->map(fn (SentMessage $sent): ?string => $sent->getOriginalMessage()->getHeaders()->get('X-Entity-Ref-ID')?->getBodyAsString());

    expect($references)->toHaveCount(2)
        ->and($references->filter()->unique())->toHaveCount(2);
});

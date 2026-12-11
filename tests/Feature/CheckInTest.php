<?php

use App\Enums\AdminPermission;
use App\Enums\OrderStatus;
use App\Enums\ScanMode;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\HeadsetDesk;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(SiteSettings::class)->set(SiteSettings::HeadsetDeskOpen, true);
});

/**
 * A ticket on an order in the given state, with someone's name on it.
 */
function gateTicket(OrderStatus $status = OrderStatus::Paid, array $attributes = []): Ticket
{
    $order = Order::factory()->paid()->create(['status' => $status, 'ticket_type_id' => TicketType::factory()->checkInOpen()]);

    return Ticket::factory()->for($order)->create([
        'ticket_type_id' => $order->ticket_type_id,
        'holder_name' => 'Ada Bello',
        'holder_email' => 'ada@example.com',
        ...$attributes,
    ]);
}

/**
 * What the scanner sends after reading a QR code or having a code typed in, on its check-in or check-out side.
 */
function scanAtGate(string $code, ?User $staff = null, ScanMode $mode = ScanMode::CheckIn): TestResponse
{
    if ($staff) {
        test()->actingAs($staff);
    }

    return test()->postJson(route('check-in.scans'), ['code' => $code, 'mode' => $mode->value]);
}

test('anyone who can’t use the headset desk is sent to the home page from the scanner', function (?User $person) {
    if ($person) {
        $this->actingAs($person);
    }

    $this->get('/check-in')->assertRedirect(route('home'));
})->with([
    'a guest' => fn (): ?User => null,
    'an admin without the desk' => fn (): User => User::factory()->withPermissions(AdminPermission::ManageOrders, AdminPermission::ViewDashboard)->create(),
    'desk staff while the desk is hidden' => function (): User {
        app(SiteSettings::class)->set(SiteSettings::HeadsetDeskOpen, false);

        return User::factory()->deskStaff()->create();
    },
]);

test('desk staff can open the scanner, which shows how many paid tickets have had a headset and how many came back', function () {
    gateTicket(attributes: ['checked_in_at' => now(), 'returned_at' => now()]);
    gateTicket(attributes: ['checked_in_at' => now()]);
    gateTicket();
    gateTicket(OrderStatus::Abandoned);

    $this->actingAs(User::factory()->deskStaff()->create())
        ->get('/check-in')
        ->assertOk()
        ->assertSeeText(['Check-in', 'Check-out', 'Start scanning'])
        ->assertSeeText('2 of 3 given')
        ->assertSeeText('1 of 2 returned')
        ->assertDontSeeText('Practice mode');
});

test('super admins can open the scanner while the desk is hidden', function () {
    app(SiteSettings::class)->set(SiteSettings::HeadsetDeskOpen, false);

    $this->actingAs(User::factory()->superAdmin()->create())->get('/check-in')->assertOk();
});

test('checking in a paid ticket gives its headset once, and scanning it again says when and by whom', function () {
    $this->travelTo('2026-12-11 18:42:00');
    $staff = User::factory()->deskStaff()->create(['name' => 'Bisi Gate']);
    $ticket = gateTicket();

    scanAtGate($ticket->deskUrl(), $staff)
        ->assertOk()
        ->assertJson([
            'result' => 'headset_given',
            'valid' => true,
            'heading' => 'Give headset',
            'name' => 'Ada Bello',
            'paid' => 'Paid ₦10,000 · full price',
            'code' => $ticket->code,
            'detail' => 'Hand them a headset and everything else they get.',
            'counts' => ['given' => 1, 'returned' => 0, 'tickets' => 1],
        ]);

    expect($ticket->fresh())
        ->checked_in_at->toDateTimeString()->toBe('2026-12-11 18:42:00')
        ->checked_in_by->toBe($staff->id);

    $this->travel(5)->minutes();

    scanAtGate($ticket->code, User::factory()->deskStaff()->create())
        ->assertOk()
        ->assertJson([
            'result' => 'already_given',
            'valid' => false,
            'heading' => 'Already has one',
            'name' => 'Ada Bello',
            'detail' => 'A headset was given on this ticket at 11 Dec, 7:42 PM by Bisi Gate. Don’t give another.',
        ]);

    expect($ticket->fresh())->checked_in_by->toBe($staff->id);
});

test('checking out a ticket takes its headset back once, and a returned headset can’t be given again', function () {
    $this->travelTo('2026-12-11 18:42:00');
    $giver = User::factory()->deskStaff()->create(['name' => 'Bisi Gate']);
    $taker = User::factory()->deskStaff()->create(['name' => 'Tunde Exit']);
    $ticket = gateTicket();

    scanAtGate($ticket->code, $giver);
    $this->travel(2)->hours();

    scanAtGate($ticket->code, $taker, ScanMode::CheckOut)
        ->assertOk()
        ->assertJson([
            'result' => 'headset_returned',
            'valid' => true,
            'heading' => 'Returned',
            'name' => 'Ada Bello',
            'detail' => 'Take the headset back. It was given at 11 Dec, 7:42 PM by Bisi Gate.',
            'counts' => ['given' => 1, 'returned' => 1, 'tickets' => 1],
        ]);

    expect($ticket->fresh())
        ->returned_at->toDateTimeString()->toBe('2026-12-11 20:42:00')
        ->returned_by->toBe($taker->id);

    scanAtGate($ticket->code, $giver, ScanMode::CheckOut)->assertJson([
        'result' => 'already_returned',
        'valid' => false,
        'heading' => 'Already returned',
        'detail' => 'This ticket’s headset was already returned at 11 Dec, 9:42 PM by Tunde Exit.',
    ]);

    scanAtGate($ticket->code, $giver)->assertJson([
        'result' => 'already_given',
        'detail' => 'A headset was given on this ticket at 11 Dec, 7:42 PM by Bisi Gate, and returned at 11 Dec, 9:42 PM by Tunde Exit. Don’t give another.',
    ]);

    expect($ticket->fresh()->returned_by)->toBe($taker->id);
});

test('only a ticket that was given a headset can be checked out', function () {
    $ticket = gateTicket();

    scanAtGate($ticket->code, User::factory()->deskStaff()->create(), ScanMode::CheckOut)
        ->assertOk()
        ->assertJson(['result' => 'no_headset_given', 'valid' => false, 'heading' => 'No headset given']);

    expect($ticket->fresh()->returned_at)->toBeNull();
});

test('a headset is still taken back after its ticket’s order was refunded', function () {
    $ticket = gateTicket(attributes: ['checked_in_at' => now()]);
    $ticket->order->update(['status' => OrderStatus::Refunded]);

    scanAtGate($ticket->code, User::factory()->deskStaff()->create(), ScanMode::CheckOut)->assertJson(['result' => 'headset_returned']);
});

test('a ticket with no name on it isn’t given a headset by the scanner, and is sent to the desk', function () {
    $ticket = gateTicket(attributes: ['holder_name' => null, 'holder_email' => null]);

    scanAtGate($ticket->code, User::factory()->deskStaff()->create())
        ->assertJson(['result' => 'not_named', 'valid' => false, 'heading' => 'Needs a name']);

    expect($ticket->fresh()->checked_in_at)->toBeNull();
});

test('a scan with an unknown side is refused', function () {
    test()->actingAs(User::factory()->deskStaff()->create())
        ->postJson(route('check-in.scans'), ['code' => gateTicket()->code, 'mode' => 'sideways'])
        ->assertJsonValidationErrors('mode');
});

test('a ticket is found from its QR code’s link or its code typed in any way', function (string $scanned) {
    gateTicket(attributes: ['code' => '7K3Q-9PXM']);

    scanAtGate($scanned, User::factory()->deskStaff()->create())->assertJson(['result' => 'headset_given']);
})->with([
    'the QR code' => fn (): string => (new Ticket(['code' => '7K3Q-9PXM']))->deskUrl(),
    'with its dash' => '7K3Q-9PXM',
    'without its dash, in small letters' => '7k3q9pxm',
    'with spaces around' => ' 7K3Q 9PXM ',
]);

test('a ticket that isn’t paid for gets no headset', function (OrderStatus $status, string $result, string $heading) {
    $ticket = gateTicket($status);

    scanAtGate($ticket->code, User::factory()->deskStaff()->create())
        ->assertOk()
        ->assertJson(['result' => $result, 'valid' => false, 'heading' => $heading, 'paid' => null]);

    expect($ticket->fresh()->checked_in_at)->toBeNull();
})->with([
    'waiting for payment' => [OrderStatus::Pending, 'not_paid', 'Not paid'],
    'abandoned' => [OrderStatus::Abandoned, 'not_paid', 'Not paid'],
    'refunded' => [OrderStatus::Refunded, 'refunded', 'Refunded'],
    'payment disputed' => [OrderStatus::Disputed, 'disputed', 'Payment disputed'],
    'test payment' => [OrderStatus::TestPayment, 'test_payment', 'Test ticket'],
]);

test('a ticket bought with a coupon shows what was paid for it, and a coupon’s ticket limit leaves the order’s other tickets at full price', function () {
    $coupon = Coupon::factory()->create(['code' => 'EARLYBIRD', 'discount_value' => 30, 'max_tickets_per_order' => 1]);
    $order = Order::factory()->paid()->for($coupon)->create([
        'ticket_type_id' => TicketType::factory()->checkInOpen(),
        'quantity' => 3,
        'unit_price' => 1_000_000,
        'discount_amount' => 300_000,
        'amount' => 2_700_000,
    ]);
    [$discounted, $fullPrice] = Ticket::factory()->named()->for($order)->count(3)->create(['ticket_type_id' => $order->ticket_type_id]);
    $staff = User::factory()->deskStaff()->create();

    scanAtGate($discounted->code, $staff)->assertJson(['result' => 'headset_given', 'paid' => 'Paid ₦7,000 · coupon EARLYBIRD']);
    scanAtGate($fullPrice->code, $staff)->assertJson(['result' => 'headset_given', 'paid' => 'Paid ₦10,000 · full price']);
});

test('a code no ticket has, such as a reissued ticket’s old one, is turned away', function () {
    $ticket = gateTicket(attributes: ['code' => '7K3Q-9PXM']);
    $ticket->update(['code' => 'ABCD-EFGH']);

    scanAtGate('7K3Q-9PXM', User::factory()->deskStaff()->create())
        ->assertOk()
        ->assertJson(['result' => 'not_found', 'valid' => false, 'heading' => 'Not a ticket', 'name' => null]);
});

test('until check-in is switched on for the ticket’s type, a good ticket shows as valid but no headset is recorded', function () {
    $staff = User::factory()->deskStaff()->create();
    $ticket = gateTicket();
    $ticket->ticketType->update(['check_in_open' => false]);

    $this->actingAs($staff)->get('/check-in')->assertSeeText('Practice mode');

    scanAtGate($ticket->code, $staff)->assertJson(['result' => 'valid_practice', 'valid' => true, 'heading' => 'Valid']);
    scanAtGate($ticket->code, $staff)->assertJson(['result' => 'valid_practice']);

    expect($ticket->fresh()->checked_in_at)->toBeNull();
});

test('check-in follows each ticket’s own type, so opening one ticket type doesn’t give headsets on another', function () {
    $staff = User::factory()->deskStaff()->create();
    $open = gateTicket();
    $closed = gateTicket();
    $closed->ticketType->update(['check_in_open' => false]);

    $this->actingAs($staff)->get('/check-in')->assertDontSeeText('Practice mode');

    scanAtGate($open->code, $staff)->assertJson(['result' => 'headset_given']);
    scanAtGate($closed->code, $staff)->assertJson(['result' => 'valid_practice']);

    expect($open->fresh()->checked_in_at)->not->toBeNull()
        ->and($closed->fresh()->checked_in_at)->toBeNull();
});

test('scans from anyone who can’t use the desk are refused, so the scanner can say they’re signed out', function (?User $person) {
    $ticket = gateTicket();

    scanAtGate($ticket->code, $person)->assertForbidden();

    expect($ticket->fresh()->checked_in_at)->toBeNull();
})->with([
    'a guest' => fn (): ?User => null,
    'an admin without the desk' => fn (): User => User::factory()->withPermissions(AdminPermission::ManageOrders)->create(),
]);

test('a scan with no code is refused', function () {
    scanAtGate('', User::factory()->deskStaff()->create())->assertJsonValidationErrors('code');
});

test('the scanner’s home-screen app sends guests to sign in and back, staff to the scanner, and others to the website', function () {
    $staff = User::factory()->deskStaff()->create();

    $this->get(route('check-in.start'))->assertRedirect(route('filament.admin.auth.login'));
    Livewire::test(Login::class)
        ->fillForm(['email' => $staff->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertRedirect(route('check-in.start'));

    $this->get(route('check-in.start'))->assertRedirect(route('check-in'));

    $this->actingAs(User::factory()->withPermissions(AdminPermission::ManageOrders)->create())
        ->get(route('check-in.start'))
        ->assertRedirect(route('home'));
});

test('phones can install the scanner as an app that opens on the scanner', function () {
    $this->get(route('check-in.manifest'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJson(['start_url' => '/check-in/start', 'scope' => '/check-in', 'display' => 'standalone']);

    $this->get(route('check-in.service-worker'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/javascript; charset=utf-8')
        ->assertHeader('Service-Worker-Allowed', '/check-in');
});

test('the dashboard, orders and headset desk link to the scanner for people who can use the desk', function () {
    $this->actingAs(User::factory()->withPermissions(AdminPermission::ViewDashboard, AdminPermission::ManageOrders, AdminPermission::UseHeadsetDesk)->create());

    Livewire::test(Dashboard::class)->assertActionVisible('checkInScanner')->assertActionHasUrl('checkInScanner', route('check-in'));
    Livewire::test(ListOrders::class)->assertActionVisible('checkInScanner');
    Livewire::test(HeadsetDesk::class)->assertActionVisible('checkInScanner')->assertActionShouldOpenUrlInNewTab('checkInScanner');

    $this->actingAs(User::factory()->withPermissions(AdminPermission::ViewDashboard, AdminPermission::ManageOrders)->create());

    Livewire::test(Dashboard::class)->assertActionHidden('checkInScanner');
    Livewire::test(ListOrders::class)->assertActionHidden('checkInScanner');
});

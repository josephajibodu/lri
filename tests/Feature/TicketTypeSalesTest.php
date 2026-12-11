<?php

use App\Enums\AdminPermission;
use App\Enums\OrderStatus;
use App\Filament\Resources\TicketTypes\Pages\ViewTicketType;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use App\Reports\TicketTypeSales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->ticketType = TicketType::factory()->create(['price' => 1_000_000]);
    $this->halfOff = Coupon::factory()->create(['code' => 'HALFOFF', 'discount_value' => 50]);
    $this->thirtyOnOne = Coupon::factory()->create(['code' => 'THIRTY', 'discount_value' => 30, 'max_tickets_per_order' => 1]);

    $order = fn (int $quantity, ?Coupon $coupon = null, int $discount = 0, OrderStatus $status = OrderStatus::Paid): Order => Order::factory()->paid()->create([
        'ticket_type_id' => $this->ticketType->id,
        'status' => $status,
        'quantity' => $quantity,
        'unit_price' => 1_000_000,
        'coupon_id' => $coupon?->id,
        'discount_amount' => $discount,
        'amount' => 1_000_000 * $quantity - $discount,
    ]);

    $order(2);
    $order(1, $this->halfOff, 500_000);
    $order(2, $this->halfOff, 1_000_000);
    $order(3, $this->thirtyOnOne, 300_000);
    $order(4, $this->halfOff, 2_000_000, OrderStatus::Refunded);
});

test('tickets are counted at the price each person actually paid, with a coupon that covers only some tickets leaving the rest at full price', function () {
    $sales = TicketTypeSales::for($this->ticketType);

    expect($sales['tickets_sold'])->toBe(8)
        ->and($sales['paid_orders'])->toBe(4)
        ->and($sales['revenue']->amount)->toBe(6_200_000)
        ->and($sales['discounts']->amount)->toBe(1_800_000)
        ->and($sales['discounted_tickets'])->toBe(4)
        ->and(array_map(fn (array $row): array => [$row['price']->amount, $row['tickets'], $row['orders'], $row['revenue']->amount, $row['coupons']], $sales['prices']))->toBe([
            [1_000_000, 4, 2, 4_000_000, 'Full price'],
            [700_000, 1, 1, 700_000, 'THIRTY'],
            [500_000, 3, 2, 1_500_000, 'HALFOFF'],
        ])
        ->and(array_map(fn (array $row): array => [$row['code'], $row['orders'], $row['discounted_tickets'], $row['discount']->amount], $sales['coupons']))->toBe([
            ['HALFOFF', 2, 3, 1_500_000],
            ['THIRTY', 1, 1, 300_000],
        ]);
});

test('organisers who manage ticket types see the sales summary on the ticket type’s page', function () {
    $this->actingAs(User::factory()->withPermissions(AdminPermission::ManageTicketTypes)->create());

    Livewire::test(ViewTicketType::class, ['record' => $this->ticketType->getRouteKey()])
        ->assertOk()
        ->assertSeeText('What people paid')
        ->assertSeeText('₦7,000')
        ->assertSeeText('₦5,000')
        ->assertSeeText('HALFOFF')
        ->assertSeeText('50% off');
});

test('people who can’t manage ticket types can’t open the sales summary', function () {
    $this->actingAs(User::factory()->withPermissions(AdminPermission::ManageOrders)->create())
        ->get(route('filament.admin.resources.ticket-types.view', $this->ticketType))
        ->assertForbidden();
});

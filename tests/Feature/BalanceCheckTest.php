<?php

use App\Enums\AdminPermission;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Filament\Widgets\BalanceOverview;
use App\Filament\Widgets\SalesOverview;
use App\Filament\Widgets\WithdrawalsTable;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Payments\Data\AccountBalance;
use App\Payments\Data\Payout;
use App\Payments\PaymentManager;
use App\Reports\BalanceCheck;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    Sleep::fake();

    config()->set('payments.providers.bachs.secret_key', 'sk_sandbox_test');
    config()->set('payments.providers.bachs.base_url', null);
});

function nairaOf(int $naira): Money
{
    return Money::of($naira * 100, 'NGN');
}

function payout(int $sent, int $fee, PayoutStatus $status = PayoutStatus::Completed): Payout
{
    return new Payout(
        id: 'pay_'.fake()->unique()->bothify('????####'),
        status: $status,
        amount: nairaOf($sent),
        fee: nairaOf($fee),
        totalDebited: nairaOf($sent + $fee),
        reference: null,
        createdAt: now()->toImmutable(),
        completedAt: $status === PayoutStatus::Completed ? now()->toImmutable() : null,
    );
}

function fakeBachsMoney(array $balance, array $payouts = []): void
{
    Http::fake([
        'sandbox-api.bachs.io/v1/balances' => Http::response(['balances' => [['currency' => 'NGN', ...$balance]]]),
        'sandbox-api.bachs.io/v1/payouts*' => Http::response(['total' => count($payouts), 'items' => $payouts]),
    ]);
}

test('what should be left is paid in, less payment fees, refund fees, withdrawals and their transfer fees', function () {
    Payment::factory()->succeeded()->create(['amount' => 1_000_000, 'fee' => 15_000, 'currency' => 'NGN']);
    Payment::factory()->succeeded()->create(['amount' => 500_000, 'fee' => 7_500, 'currency' => 'NGN', 'order_id' => Order::factory()->create(['status' => OrderStatus::TestPayment])]);
    Payment::factory()->succeeded()->create(['amount' => 2_000_000, 'fee' => 30_000, 'currency' => 'NGN', 'status' => PaymentStatus::Refunded]);
    Payment::factory()->create(['amount' => 9_000_000, 'currency' => 'NGN', 'status' => PaymentStatus::Expired]);

    $check = BalanceCheck::for(
        new AccountBalance(available: nairaOf(1_000), pending: nairaOf(0), held: nairaOf(0)),
        [payout(10_000, 50), payout(2_000, 50, PayoutStatus::Processing), payout(99_000, 50, PayoutStatus::Failed)],
    );

    // ₦15,000 in, ₦225 + ₦300 kept by Bachs, ₦12,000 withdrawn, ₦100 in transfer fees.
    expect($check['paid_in']->format())->toBe('₦15,000')
        ->and($check['test_payments']->format())->toBe('₦5,000')
        ->and($check['payment_fees']->format())->toBe('₦225')
        ->and($check['refund_fees']->format())->toBe('₦300')
        ->and($check['withdrawn']->format())->toBe('₦12,000')
        ->and($check['withdrawal_fees']->format())->toBe('₦100')
        ->and($check['withdrawals'])->toBe(2)
        ->and($check['on_its_way'])->toBe(1)
        ->and($check['expected']->format())->toBe('₦2,375')
        ->and($check['difference']->format())->toBe('-₦1,375');
});

test('Bachs’s balance counts money still settling and money held back', function () {
    fakeBachsMoney(['available_balance' => '1000.00', 'pending_balance' => '250.50', 'reserve_balance' => '100.00', 'held_for_disputes' => '20.00']);

    $balance = BalanceCheck::fromProvider()['balance'];

    expect($balance->held->format())->toBe('₦120')
        ->and($balance->total()->format())->toBe('₦1,370.50');
});

test('every withdrawal is read from Bachs, page by page, with its status in our words', function () {
    $item = fn (string $id, string $status): array => ['id' => $id, 'status' => $status, 'amount' => '5000.00', 'currency' => 'NGN', 'source_currency' => 'NGN', 'fee' => '50.00', 'total_debited' => '5050.00', 'created_at' => '2026-12-01T10:00:00Z'];

    Http::fake([
        'sandbox-api.bachs.io/v1/payouts?limit=100&offset=0' => Http::response(['total' => 101, 'items' => [$item('pay_1', 'completed'), ...array_fill(0, 99, $item('pay_2', 'processing'))]]),
        'sandbox-api.bachs.io/v1/payouts?limit=100&offset=100' => Http::response(['total' => 101, 'items' => [$item('pay_3', 'rejected')]]),
    ]);

    $payouts = collect(app(PaymentManager::class)->driver('bachs')->payouts())->keyBy('id');

    expect($payouts)->toHaveCount(3)
        ->and($payouts['pay_1']->status)->toBe(PayoutStatus::Completed)
        ->and($payouts['pay_2']->status)->toBe(PayoutStatus::Processing)
        ->and($payouts['pay_3']->status)->toBe(PayoutStatus::Failed)
        ->and($payouts['pay_1']->totalDebited->format())->toBe('₦5,050');
});

test('the money panel shows Bachs’s figures and whether they add up', function () {
    Payment::factory()->succeeded()->create(['amount' => 1_000_000, 'fee' => 15_000, 'currency' => 'NGN']);
    fakeBachsMoney(['available_balance' => '5000.00', 'pending_balance' => '0.00'], [
        ['id' => 'pay_1', 'status' => 'completed', 'amount' => '4800.00', 'currency' => 'NGN', 'fee' => '50.00', 'total_debited' => '4850.00', 'reference' => 'WD-1', 'created_at' => '2026-12-01T10:00:00Z'],
    ]);

    $this->actingAs(User::factory()->withPermissions(AdminPermission::ViewBalance)->create());

    Livewire::test(BalanceOverview::class)
        ->assertSeeText(['₦10,000', '₦4,800', '₦5,000 can be withdrawn', 'It all adds up']);
    Livewire::test(WithdrawalsTable::class)
        ->assertSeeText(['WD-1', '₦4,850', 'In the bank']);
});

test('the money panel still shows what the site knows when Bachs can’t be reached', function () {
    Payment::factory()->succeeded()->create(['amount' => 1_000_000, 'fee' => 15_000, 'currency' => 'NGN']);
    Http::fake(['*' => Http::response(['detail' => 'Down'], 503)]);

    $this->actingAs(User::factory()->withPermissions(AdminPermission::ViewBalance)->create());

    Livewire::test(BalanceOverview::class)->assertOk()->assertSeeText(['₦10,000', 'Couldn’t reach Bachs']);
    Livewire::test(WithdrawalsTable::class)->assertOk()->assertSeeText('Couldn’t reach Bachs');
});

test('only people allowed to see the balance get the money panel, and it alone opens the dashboard', function () {
    $this->actingAs(User::factory()->withPermissions(AdminPermission::ViewDashboard)->create());

    expect(BalanceOverview::canView())->toBeFalse()->and(WithdrawalsTable::canView())->toBeFalse();

    $this->actingAs(User::factory()->withPermissions(AdminPermission::ViewBalance)->create());

    expect(BalanceOverview::canView())->toBeTrue()->and(SalesOverview::canView())->toBeFalse();
    $this->get('/admin/dashboard')->assertOk();
});

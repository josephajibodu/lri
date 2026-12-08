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
use Illuminate\Support\Facades\Cache;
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

test('what should be left is paid in, less fees taken from the price, refund fees, withdrawals and their transfer fees', function () {
    Payment::factory()->succeeded()->create(['amount' => 1_000_000, 'fee' => 15_000, 'currency' => 'NGN']);
    Payment::factory()->succeeded()->create(['amount' => 1_000_000, 'amount_paid' => 1_015_000, 'fee' => 15_000, 'currency' => 'NGN']);
    Payment::factory()->succeeded()->create(['amount' => 500_000, 'fee' => 7_500, 'currency' => 'NGN', 'order_id' => Order::factory()->create(['status' => OrderStatus::TestPayment])]);
    Payment::factory()->succeeded()->create(['amount' => 2_000_000, 'fee' => 30_000, 'currency' => 'NGN', 'status' => PaymentStatus::Refunded]);
    Payment::factory()->create(['amount' => 9_000_000, 'currency' => 'NGN', 'status' => PaymentStatus::Expired]);

    $check = BalanceCheck::for(
        new AccountBalance(available: nairaOf(12_375), pending: nairaOf(0), held: nairaOf(0)),
        [payout(10_000, 50), payout(2_000, 50, PayoutStatus::Processing), payout(99_000, 50, PayoutStatus::Failed)],
    );

    // ₦25,000 in, of which one buyer paid the ₦150 fee on top. ₦225 + ₦300 came from the price, ₦12,000 withdrawn,
    // ₦100 in transfer fees.
    expect($check['paid_in']->format())->toBe('₦25,000')
        ->and($check['test_payments']->format())->toBe('₦5,000')
        ->and($check['payment_fees']->format())->toBe('₦375')
        ->and($check['fees_paid_by_buyers']->format())->toBe('₦150')
        ->and($check['fees_paid_by_us']->format())->toBe('₦225')
        ->and($check['without_amount_paid'])->toBe(3)
        ->and($check['refund_fees']->format())->toBe('₦300')
        ->and($check['withdrawn']->format())->toBe('₦12,000')
        ->and($check['withdrawal_fees']->format())->toBe('₦100')
        ->and($check['withdrawals'])->toBe(2)
        ->and($check['on_its_way'])->toBe(1)
        ->and($check['expected']->format())->toBe('₦12,375')
        ->and($check['difference']->format())->toBe('₦0');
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

test('what each buyer paid is read from Bachs, page by page, leaving out charges nobody paid', function () {
    $charge = fn (string $reference, string $paid): array => ['reference' => $reference, 'status' => 'succeeded', 'amount_paid' => $paid, 'currency' => 'NGN', 'fee' => '150.00'];

    Http::fake([
        'sandbox-api.bachs.io/v1/payments?limit=100&offset=0' => Http::response(['items' => [$charge('LRI-A', '10150.00'), $charge('LRI-B', '0.00')], 'pagination' => ['has_more' => true]]),
        'sandbox-api.bachs.io/v1/payments?limit=100&offset=2' => Http::response(['items' => [$charge('LRI-C', '7105.00')], 'pagination' => ['has_more' => false]]),
    ]);

    $paid = app(PaymentManager::class)->driver('bachs')->amountsPaid();

    expect(array_keys($paid))->toBe(['LRI-A', 'LRI-C'])
        ->and($paid['LRI-C']->format())->toBe('₦7,105');
});

test('the money panel shows Bachs’s figures and whether they add up', function () {
    Payment::factory()->succeeded()->create(['amount' => 1_000_000, 'amount_paid' => 1_015_000, 'fee' => 15_000, 'currency' => 'NGN']);
    fakeBachsMoney(['available_balance' => '5150.00', 'pending_balance' => '0.00'], [
        ['id' => 'pay_1', 'status' => 'completed', 'amount' => '4800.00', 'currency' => 'NGN', 'fee' => '50.00', 'total_debited' => '4850.00', 'reference' => 'WD-1', 'created_at' => '2026-12-01T10:00:00Z'],
    ]);

    $this->actingAs(User::factory()->withPermissions(AdminPermission::ViewBalance)->create());

    Livewire::test(BalanceOverview::class)
        ->assertSeeText(['₦10,000', '₦150 more paid by buyers on top of the price', '₦4,800', '₦5,150 can be withdrawn', 'It all adds up']);
    Livewire::test(WithdrawalsTable::class)
        ->assertSeeText(['WD-1', '₦4,850', 'In the bank']);
});

test('the money panel reads Bachs’s figures back from a cache that won’t rebuild objects', function () {
    config()->set('cache.stores.array.serialize', true);
    config()->set('cache.serializable_classes', false);
    Cache::purge('array');

    fakeBachsMoney(['available_balance' => '5150.00', 'pending_balance' => '0.00'], [
        ['id' => 'pay_1', 'status' => 'completed', 'amount' => '4800.00', 'currency' => 'NGN', 'fee' => '50.00', 'total_debited' => '4850.00', 'reference' => 'WD-1', 'created_at' => '2026-12-01T10:00:00Z'],
    ]);

    $this->actingAs(User::factory()->withPermissions(AdminPermission::ViewBalance)->create());

    Livewire::test(WithdrawalsTable::class)->assertSeeText(['WD-1', '₦4,850']);
    Livewire::test(WithdrawalsTable::class)->assertSeeText(['WD-1', '₦4,850', '1 Dec 2026, 11:00 AM']);
    Livewire::test(BalanceOverview::class)->assertSeeText('₦5,150 can be withdrawn');

    Http::assertSentCount(2);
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

test('the backfill fills in what each buyer paid from Bachs, and running it again changes nothing', function () {
    $onTop = Payment::factory()->succeeded()->create(['reference' => 'LRI-AAAAAA-0001', 'amount' => 1_000_000, 'currency' => 'NGN']);
    $early = Payment::factory()->succeeded()->create(['reference' => 'LRI-BBBBBB-0001', 'amount' => 1_000_000, 'currency' => 'NGN']);
    $notAtBachs = Payment::factory()->succeeded()->create(['reference' => 'LRI-CCCCCC-0001', 'amount' => 1_000_000, 'currency' => 'NGN']);
    Http::fake(['sandbox-api.bachs.io/v1/payments*' => Http::response(['items' => [
        ['reference' => 'LRI-AAAAAA-0001', 'status' => 'succeeded', 'amount_paid' => '10150.00', 'currency' => 'NGN'],
        ['reference' => 'LRI-BBBBBB-0001', 'status' => 'succeeded', 'amount_paid' => '10000.00', 'currency' => 'NGN'],
    ], 'pagination' => ['has_more' => false]])]);

    $this->artisan('payments:backfill-amount-paid --dry-run')->expectsOutputToContain('Would update 2 payments')->assertSuccessful();

    expect($onTop->fresh()->amount_paid)->toBeNull();

    $this->artisan('payments:backfill-amount-paid')->expectsOutputToContain('Updated 2 payments, 0 already right')->assertSuccessful();

    expect($onTop->fresh()->amount_paid)->toBe(1_015_000)
        ->and($early->fresh()->amount_paid)->toBe(1_000_000)
        ->and($notAtBachs->fresh()->amount_paid)->toBeNull();

    $this->artisan('payments:backfill-amount-paid')->expectsOutputToContain('Updated 0 payments, 2 already right')->assertSuccessful();
});

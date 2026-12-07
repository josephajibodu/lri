<?php

namespace App\Reports;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Models\Payment;
use App\Payments\Data\AccountBalance;
use App\Payments\Data\Payout;
use App\Payments\PaymentManager;
use App\Support\Money;
use Illuminate\Support\Facades\Cache;

/**
 * Whether the money the payment provider holds adds up with what buyers paid and what was withdrawn. Always covers
 * every payment since sales began, since the balance does too.
 *
 * What should be left is everything paid in, less the provider's fee on each payment, less what refunds cost, less
 * every withdrawal and its fee. Anything else is the difference, for someone to look into. A refund costs the fee,
 * since the provider keeps it and sends the rest back. A partly refunded payment counts as paid in full and a short
 * payment not at all, since neither says how much, so both are listed as unsure.
 */
final class BalanceCheck
{
    /**
     * How long the provider's balance and withdrawals are kept before asking again, in seconds.
     */
    public const CacheSeconds = 60;

    /**
     * The provider's balance and withdrawals, asked for at most once a minute so the dashboard doesn't hammer it.
     *
     * @return array{balance: AccountBalance, payouts: list<Payout>, fetched_at: int}
     */
    public static function fromProvider(string $currency = 'NGN'): array
    {
        return Cache::remember(self::cacheKey($currency), self::CacheSeconds, function () use ($currency): array {
            $provider = app(PaymentManager::class)->driver();

            return [
                'balance' => $provider->balance($currency),
                'payouts' => $provider->payouts(),
                'fetched_at' => now()->getTimestamp(),
            ];
        });
    }

    /**
     * Forget what the provider said, so the next look asks again.
     */
    public static function refresh(string $currency = 'NGN'): void
    {
        Cache::forget(self::cacheKey($currency));
    }

    /**
     * @param  list<Payout>  $payouts
     * @return array{paid_in: Money, test_payments: Money, payment_fees: Money, refunds: int, refund_fees: Money, unsure: int, withdrawn: Money, withdrawal_fees: Money, withdrawals: int, on_its_way: int, expected: Money, actual: ?Money, difference: ?Money}
     */
    public static function for(?AccountBalance $balance, array $payouts, string $currency = 'NGN'): array
    {
        $collected = Payment::query()->where('currency', $currency)->whereNotNull('paid_at');

        $kept = (clone $collected)->whereIn('status', [PaymentStatus::Succeeded, PaymentStatus::Disputed, PaymentStatus::PartiallyRefunded]);
        $paidIn = (int) (clone $kept)->sum('amount');
        $paymentFees = (int) (clone $kept)->sum('fee');
        $testPayments = (int) (clone $kept)->whereRelation('order', 'status', OrderStatus::TestPayment)->sum('amount');

        $refunded = (clone $collected)->where('status', PaymentStatus::Refunded);
        $refundFees = (int) (clone $refunded)->sum('fee');

        $withdrawals = collect($payouts)->filter(fn (Payout $payout): bool => $payout->status->tookMoney() && $payout->totalDebited->currency === $currency);
        $withdrawn = $withdrawals->sum(fn (Payout $payout): int => $payout->totalDebited->amount - $payout->fee->amount);
        $withdrawalFees = $withdrawals->sum(fn (Payout $payout): int => $payout->fee->amount);

        $expected = $paidIn - $paymentFees - $refundFees - $withdrawn - $withdrawalFees;
        $actual = $balance?->total();

        return [
            'paid_in' => Money::of($paidIn, $currency),
            'test_payments' => Money::of($testPayments, $currency),
            'payment_fees' => Money::of($paymentFees, $currency),
            'refunds' => (clone $refunded)->count(),
            'refund_fees' => Money::of($refundFees, $currency),
            'unsure' => Payment::query()->where('currency', $currency)->whereIn('status', [PaymentStatus::PartiallyRefunded, PaymentStatus::Underpaid])->count(),
            'withdrawn' => Money::of($withdrawn, $currency),
            'withdrawal_fees' => Money::of($withdrawalFees, $currency),
            'withdrawals' => $withdrawals->count(),
            'on_its_way' => $withdrawals->filter(fn (Payout $payout): bool => $payout->status === PayoutStatus::Processing)->count(),
            'expected' => Money::of($expected, $currency),
            'actual' => $actual,
            'difference' => $actual === null ? null : Money::of($actual->amount - $expected, $currency),
        ];
    }

    private static function cacheKey(string $currency): string
    {
        return 'balance-check:'.strtolower($currency);
    }
}

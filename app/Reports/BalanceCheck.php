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
 * What should be left is every ticket payment, less the provider's fees that came out of our money, less every
 * withdrawal and its fee. Anything else is the difference, for someone to look into. The provider takes its fee from
 * what the buyer paid, so when the buyer paid it on top of the ticket price (amount_paid is more than amount) it costs
 * us nothing; only the earliest payments, made before that, had it taken from the price. A refund sends back what the
 * buyer paid less the fee. A partly refunded payment counts as paid in full and a short payment not at all, since
 * neither says how much went back or came in, so both are listed as unsure.
 */
final class BalanceCheck
{
    /**
     * How long the provider's balance and withdrawals are kept before asking again, in seconds.
     */
    public const CacheSeconds = 60;

    /**
     * The provider's balance and withdrawals, asked for at most once a minute so the dashboard doesn't hammer it.
     * They are cached as plain values, since the cache is set to never rebuild objects it reads back.
     *
     * @return array{balance: AccountBalance, payouts: list<Payout>, fetched_at: int}
     */
    public static function fromProvider(string $currency = 'NGN'): array
    {
        $cached = Cache::remember(self::cacheKey($currency), self::CacheSeconds, function () use ($currency): array {
            $provider = app(PaymentManager::class)->driver();

            return [
                'balance' => $provider->balance($currency)->toArray(),
                'payouts' => array_map(fn (Payout $payout): array => $payout->toArray(), $provider->payouts()),
                'fetched_at' => now()->getTimestamp(),
            ];
        });

        return [
            'balance' => AccountBalance::fromArray($cached['balance']),
            'payouts' => array_map(Payout::fromArray(...), $cached['payouts']),
            'fetched_at' => $cached['fetched_at'],
        ];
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
     * @return array{paid_in: Money, test_payments: Money, payment_fees: Money, fees_paid_by_buyers: Money, fees_paid_by_us: Money, without_amount_paid: int, refunds: int, refund_fees: Money, unsure: int, withdrawn: Money, withdrawal_fees: Money, withdrawals: int, on_its_way: int, expected: Money, actual: ?Money, difference: ?Money}
     */
    public static function for(?AccountBalance $balance, array $payouts, string $currency = 'NGN'): array
    {
        $collected = Payment::query()->where('currency', $currency)->whereNotNull('paid_at');

        $kept = (clone $collected)->whereIn('status', [PaymentStatus::Succeeded, PaymentStatus::Disputed, PaymentStatus::PartiallyRefunded]);
        $paidIn = (int) (clone $kept)->sum('amount');
        $paymentFees = (int) (clone $kept)->sum('fee');
        $feesPaidByUs = (clone $kept)->get(['amount', 'amount_paid', 'fee'])->sum(fn (Payment $payment): int => self::feePaidByUs($payment));
        $testPayments = (int) (clone $kept)->whereRelation('order', 'status', OrderStatus::TestPayment)->sum('amount');

        $refunded = (clone $collected)->where('status', PaymentStatus::Refunded);
        $refundFees = (clone $refunded)->get(['amount', 'amount_paid', 'fee'])->sum(fn (Payment $payment): int => self::feePaidByUs($payment));

        $withdrawals = collect($payouts)->filter(fn (Payout $payout): bool => $payout->status->tookMoney() && $payout->totalDebited->currency === $currency);
        $withdrawn = $withdrawals->sum(fn (Payout $payout): int => $payout->totalDebited->amount - $payout->fee->amount);
        $withdrawalFees = $withdrawals->sum(fn (Payout $payout): int => $payout->fee->amount);

        $expected = $paidIn - $feesPaidByUs - $refundFees - $withdrawn - $withdrawalFees;
        $actual = $balance?->total();

        return [
            'paid_in' => Money::of($paidIn, $currency),
            'test_payments' => Money::of($testPayments, $currency),
            'payment_fees' => Money::of($paymentFees, $currency),
            'fees_paid_by_buyers' => Money::of($paymentFees - $feesPaidByUs, $currency),
            'fees_paid_by_us' => Money::of($feesPaidByUs, $currency),
            'without_amount_paid' => (clone $collected)->whereNull('amount_paid')->count(),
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

    /**
     * The part of a payment's fee that came out of the ticket price rather than on top of it. A payment that doesn't
     * say what the buyer paid counts as paying nothing on top.
     */
    private static function feePaidByUs(Payment $payment): int
    {
        $paidOnTop = $payment->amount_paid === null ? 0 : max(0, $payment->amount_paid - $payment->amount);

        return max(0, (int) $payment->fee - $paidOnTop);
    }

    private static function cacheKey(string $currency): string
    {
        return 'balance-check:v2:'.strtolower($currency);
    }
}

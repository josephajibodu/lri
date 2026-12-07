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
 * what the buyer paid, so when the buyer paid it on top of the ticket price it costs us nothing; only the earliest
 * payments, made before that, had it taken from the price. A refund sends back what the buyer paid less the fee. A partly refunded payment counts as paid in full and a short
 * payment not at all, since neither says how much, so both are listed as unsure.
 */
final class BalanceCheck
{
    /**
     * How long the provider's balance and withdrawals are kept before asking again, in seconds.
     */
    public const CacheSeconds = 60;

    /**
     * The provider's balance, withdrawals and what each buyer paid, asked for at most once a minute so the dashboard
     * doesn't hammer it.
     *
     * @return array{balance: AccountBalance, payouts: list<Payout>, amounts_paid: array<string, Money>, fetched_at: int}
     */
    public static function fromProvider(string $currency = 'NGN'): array
    {
        return Cache::remember(self::cacheKey($currency), self::CacheSeconds, function () use ($currency): array {
            $provider = app(PaymentManager::class)->driver();

            return [
                'balance' => $provider->balance($currency),
                'payouts' => $provider->payouts(),
                'amounts_paid' => $provider->amountsPaid(),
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
     * @param  array<string, Money>  $amountsPaid  what each buyer paid by payment reference; a payment missing here counts as paying no fee on top
     * @return array{paid_in: Money, test_payments: Money, payment_fees: Money, fees_paid_by_buyers: Money, fees_paid_by_us: Money, refunds: int, refund_fees: Money, unsure: int, withdrawn: Money, withdrawal_fees: Money, withdrawals: int, on_its_way: int, expected: Money, actual: ?Money, difference: ?Money}
     */
    public static function for(?AccountBalance $balance, array $payouts, array $amountsPaid = [], string $currency = 'NGN'): array
    {
        $collected = Payment::query()->where('currency', $currency)->whereNotNull('paid_at');

        $kept = (clone $collected)->whereIn('status', [PaymentStatus::Succeeded, PaymentStatus::Disputed, PaymentStatus::PartiallyRefunded]);
        $paidIn = (int) (clone $kept)->sum('amount');
        $paymentFees = (int) (clone $kept)->sum('fee');
        $feesPaidByUs = (clone $kept)->get(['reference', 'amount', 'fee'])->sum(fn (Payment $payment): int => self::feePaidByUs($payment, $amountsPaid));
        $testPayments = (int) (clone $kept)->whereRelation('order', 'status', OrderStatus::TestPayment)->sum('amount');

        $refunded = (clone $collected)->where('status', PaymentStatus::Refunded);
        $refundFees = (clone $refunded)->get(['reference', 'amount', 'fee'])->sum(fn (Payment $payment): int => self::feePaidByUs($payment, $amountsPaid));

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
     * The part of a payment's fee that came out of the ticket price rather than on top of it.
     *
     * @param  array<string, Money>  $amountsPaid
     */
    private static function feePaidByUs(Payment $payment, array $amountsPaid): int
    {
        $paid = $amountsPaid[$payment->reference] ?? null;
        $paidOnTop = $paid === null ? 0 : max(0, $paid->amount - $payment->amount);

        return max(0, (int) $payment->fee - $paidOnTop);
    }

    private static function cacheKey(string $currency): string
    {
        return 'balance-check:'.strtolower($currency);
    }
}

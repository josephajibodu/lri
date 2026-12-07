<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Payments\PaymentManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:backfill-amount-paid {--dry-run : Show what would change without saving it}')]
#[Description('Fill in what each buyer actually paid, fee included, from Bachs’s own record of each payment')]
class BackfillAmountPaid extends Command
{
    /**
     * Payments saved before the site kept what buyers paid have it empty, and Bachs is the only record of it. Running
     * this again is safe: it only changes a payment whose amount differs from what Bachs says.
     */
    public function handle(PaymentManager $payments): int
    {
        $provider = $payments->driver('bachs');
        $amountsPaid = $provider->amountsPaid();

        $changes = [];
        $alreadyRight = 0;

        Payment::query()
            ->where('provider', $provider->name())
            ->whereIn('reference', array_keys($amountsPaid))
            ->orderBy('id')
            ->each(function (Payment $payment) use ($amountsPaid, &$changes, &$alreadyRight): void {
                $paid = $amountsPaid[$payment->reference];

                if ($paid->currency !== $payment->currency) {
                    return;
                }

                if ($payment->amount_paid === $paid->amount) {
                    $alreadyRight++;

                    return;
                }

                $changes[] = [
                    $payment->reference,
                    $payment->money()->format(),
                    $payment->amountPaid()?->format() ?? 'empty',
                    $paid->format(),
                ];

                if (! $this->option('dry-run')) {
                    $payment->update(['amount_paid' => $paid->amount]);
                }
            });

        if ($changes !== []) {
            $this->table(['Payment', 'Asked for', 'Saved before', 'Bachs says paid'], $changes);
        }

        $unknown = count($amountsPaid) - count($changes) - $alreadyRight;

        $this->info(sprintf(
            '%s %d %s, %d already right%s.',
            $this->option('dry-run') ? 'Would update' : 'Updated',
            count($changes),
            str('payment')->plural(count($changes)),
            $alreadyRight,
            $unknown > 0 ? ", {$unknown} paid at Bachs but not found here" : '',
        ));

        return self::SUCCESS;
    }
}

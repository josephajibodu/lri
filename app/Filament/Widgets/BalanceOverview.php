<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ReadsProviderBalance;
use App\Payments\Data\AccountBalance;
use App\Reports\BalanceCheck;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

/**
 * Whether the money in Bachs adds up: paid in, less fees and withdrawals, against what Bachs says it holds. Covers
 * everything since sales began, whatever period the dashboard shows.
 */
class BalanceOverview extends StatsOverviewWidget
{
    use ReadsProviderBalance;

    protected static ?int $sort = 2;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Money in Bachs';

    protected int|array|null $columns = 3;

    /**
     * Show Bachs's latest figures after someone asks it again from the withdrawals table.
     */
    #[On('balance-refreshed')]
    public function refreshBalance(): void
    {
        $this->providerMoney = null;
    }

    protected function getDescription(): ?string
    {
        $live = $this->providerMoney();

        return 'Since sales began, whatever period is picked above. '.($live === null
            ? 'Bachs couldn’t be reached just now, so its figures are missing.'
            : 'Bachs checked at '.CarbonImmutable::createFromTimestamp($live['fetched_at'])->setTimezone('Africa/Lagos')->format('g:i A').'.');
    }

    protected function getStats(): array
    {
        $live = $this->providerMoney();
        $check = BalanceCheck::for($live['balance'] ?? null, $live['payouts'] ?? []);
        $missing = '–';

        return [
            Stat::make('Ticket payments', $check['paid_in']->format())
                ->description($check['test_payments']->amount > 0
                    ? 'Includes '.$check['test_payments']->format().' of test payments'
                    : 'The ticket prices paid, without Bachs’s fee'),
            Stat::make('Bachs fees taken from our money', Money::of($check['fees_paid_by_us']->amount + $check['refund_fees']->amount, $check['payment_fees']->currency)->format())
                ->description(collect([
                    $check['fees_paid_by_buyers']->format().' more paid by buyers on top of the price',
                    $check['refunds'] > 0 ? $check['refunds'].' refunded '.str('payment')->plural($check['refunds']).' cost '.$check['refund_fees']->format() : null,
                    $check['without_amount_paid'] > 0 ? $check['without_amount_paid'].' '.str('payment')->plural($check['without_amount_paid']).' missing what the buyer paid: run payments:backfill-amount-paid' : null,
                ])->filter()->implode(' · '))
                ->color($check['without_amount_paid'] > 0 ? 'warning' : null),
            Stat::make('Withdrawn to the bank', $live === null ? $missing : $check['withdrawn']->format())
                ->description($live === null ? 'From Bachs' : collect([
                    $check['withdrawals'].' '.str('withdrawal')->plural($check['withdrawals']),
                    $check['withdrawal_fees']->format().' in transfer fees',
                    $check['on_its_way'] > 0 ? $check['on_its_way'].' on its way' : null,
                ])->filter()->implode(' · ')),
            Stat::make('Should be left', $live === null ? $missing : $check['expected']->format())
                ->description('Ticket payments, less fees from our money, withdrawals and transfer fees'),
            Stat::make('In Bachs now', $check['actual']?->format() ?? $missing)
                ->description($live === null ? 'Couldn’t reach Bachs' : $this->balanceParts($live['balance']))
                ->color('primary'),
            Stat::make('Difference', $check['difference']?->format() ?? $missing)
                ->description($this->differenceNote($check['difference'], $check['unsure']))
                ->color(match (true) {
                    $check['difference'] === null => 'gray',
                    $check['difference']->amount === 0 => 'success',
                    default => 'warning',
                }),
        ];
    }

    /**
     * How Bachs's balance splits up, leaving out parts that are empty.
     */
    private function balanceParts(AccountBalance $balance): string
    {
        return collect([
            $balance->available->format().' can be withdrawn',
            $balance->pending->amount > 0 ? $balance->pending->format().' still settling' : null,
            $balance->held->amount > 0 ? $balance->held->format().' held back' : null,
        ])->filter()->implode(' · ');
    }

    /**
     * What the difference means, in words.
     */
    private function differenceNote(?Money $difference, int $unsure): string
    {
        $note = match (true) {
            $difference === null => 'Needs Bachs’s figures',
            $difference->amount === 0 => 'It all adds up',
            $difference->amount > 0 => 'Bachs holds more than expected',
            default => 'Bachs holds less than expected',
        };

        return $unsure > 0 ? $note.' · '.$unsure.' partly refunded or short '.str('payment')->plural($unsure).' can’t be counted exactly' : $note;
    }
}

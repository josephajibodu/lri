<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ReadsProviderBalance;
use App\Payments\Data\Payout;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Every withdrawal from Bachs to the bank, read from Bachs itself, so nobody has to note them down.
 */
class WithdrawalsTable extends TableWidget
{
    use ReadsProviderBalance;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Withdrawals from Bachs';

    public function table(Table $table): Table
    {
        return $table
            ->description('What reached the bank, Bachs’s fee for sending it, and the total that left the balance.')
            ->records(fn (): array => collect($this->providerMoney()['payouts'] ?? [])
                ->mapWithKeys(fn (Payout $payout): array => [$payout->id => [
                    'date' => $payout->createdAt?->setTimezone('Africa/Lagos')->format('j M Y, g:i A') ?? '–',
                    'amount' => $payout->amount->format(),
                    'fee' => $payout->fee->format(),
                    'total' => $payout->totalDebited->format(),
                    'status' => $payout->status,
                    'reference' => $payout->reference ?? $payout->id,
                    'failure' => $payout->failureReason,
                ]])
                ->all())
            ->columns([
                TextColumn::make('date')->label('Requested'),
                TextColumn::make('amount')->label('Sent to the bank')->alignEnd()->weight('bold'),
                TextColumn::make('fee')->label('Transfer fee')->alignEnd(),
                TextColumn::make('total')->label('Taken from Bachs')->alignEnd(),
                TextColumn::make('status')->badge()->description(fn (array $record): ?string => $record['failure']),
                TextColumn::make('reference'),
            ])
            ->headerActions([
                Action::make('refresh')
                    ->label('Check Bachs again')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('gray')
                    ->action(function (): void {
                        $this->forgetProviderMoney();
                        $this->dispatch('balance-refreshed');
                    }),
            ])
            ->emptyStateHeading(fn (): string => $this->providerMoney() === null ? 'Couldn’t reach Bachs' : 'No withdrawals yet')
            ->paginated(false);
    }
}

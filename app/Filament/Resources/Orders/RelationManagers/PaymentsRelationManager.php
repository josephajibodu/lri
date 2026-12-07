<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Models\Payment;
use App\Support\Money;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/**
 * Every attempt to pay for the order, failed ones included.
 */
class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Payment attempts';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reference')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->copyable()->fontFamily('mono'),
                TextColumn::make('method')->badge()->color('gray')->placeholder('–'),
                TextColumn::make('status')->badge(),
                TextColumn::make('failure_reason')
                    ->label('Why it failed')
                    ->description(fn (Payment $payment): ?string => $payment->failure_message)
                    ->placeholder('–')
                    ->wrap(),
                TextColumn::make('amount')->label('Asked for')->formatStateUsing(fn (Payment $payment): string => $payment->money()->format())->alignEnd(),
                TextColumn::make('amount_paid')->label('Buyer paid')->formatStateUsing(fn (Payment $payment): string => $payment->amountPaid()?->format() ?? '–')->alignEnd()->placeholder('–'),
                TextColumn::make('fee')->formatStateUsing(fn (Payment $payment): string => $payment->fee === null ? '–' : Money::of($payment->fee, $payment->currency)->format())->alignEnd()->placeholder('–'),
                TextColumn::make('provider_lines')
                    ->label('Provider')
                    ->state(fn (Payment $payment): array => array_values(array_filter([
                        Str::headline($payment->provider),
                        $payment->provider_checkout_id,
                        $payment->provider_payment_id,
                    ])))
                    ->listWithLineBreaks()
                    ->formatStateUsing(fn (string $state, Payment $payment): string => filled($idLabel = $this->providerIdLabel($state, $payment)) ? "{$idLabel}: {$state}" : $state)
                    ->size(fn (string $state, Payment $payment): TextSize => $this->providerIdLabel($state, $payment) ? TextSize::ExtraSmall : TextSize::Small)
                    ->color(fn (string $state, Payment $payment): ?string => $this->providerIdLabel($state, $payment) ? 'gray' : null)
                    ->icon(fn (string $state, Payment $payment): ?Heroicon => $this->providerIdLabel($state, $payment) ? Heroicon::OutlinedSquare2Stack : null)
                    ->iconPosition(IconPosition::After)
                    ->tooltip(fn (string $state, Payment $payment): ?string => $this->providerIdLabel($state, $payment) ? 'Click to copy' : null)
                    ->copyable(fn (string $state, Payment $payment): bool => filled($this->providerIdLabel($state, $payment)))
                    ->copyableState(fn (string $state): string => $state)
                    ->toggleable(),
                TextColumn::make('provider_status')->label('Provider says')->placeholder('–')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Started')->dateTime('j M, g:i A', 'Africa/Lagos'),
                TextColumn::make('paid_at')->label('Paid')->dateTime('j M, g:i A', 'Africa/Lagos')->placeholder('–'),
                TextColumn::make('last_checked_at')->label('Last checked')->since()->placeholder('Never')->toggleable(isToggledHiddenByDefault: true),
            ]);
    }

    /**
     * Which of the provider's IDs a line in the provider column is, or null for the line with the provider's name.
     */
    private function providerIdLabel(string $line, Payment $payment): ?string
    {
        return match ($line) {
            $payment->provider_checkout_id => 'Checkout',
            $payment->provider_payment_id => 'Charge',
            default => null,
        };
    }
}

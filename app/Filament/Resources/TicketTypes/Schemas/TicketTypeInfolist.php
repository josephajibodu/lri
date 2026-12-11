<?php

namespace App\Filament\Resources\TicketTypes\Schemas;

use App\Models\TicketType;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

/**
 * A ticket type's sales: the headline numbers, how many people paid each price, and what each coupon did. Only paid
 * orders count.
 */
class TicketTypeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Sales')
                    ->description('Paid orders only. Refunded, disputed and test payments are left out.')
                    ->schema([
                        static::figure('tickets_sold', 'Tickets sold', fn (TicketType $record): string => number_format($record->sales()['tickets_sold']))
                            ->helperText(fn (TicketType $record): string => number_format($record->sales()['paid_orders']).' paid '.str('order')->plural($record->sales()['paid_orders'])),
                        static::figure('revenue', 'Money taken', fn (TicketType $record): string => $record->sales()['revenue']->format())
                            ->helperText('What buyers were charged, before Bachs’s fee'),
                        static::figure('discounts', 'Given away in discounts', fn (TicketType $record): string => $record->sales()['discounts']->format())
                            ->helperText(fn (TicketType $record): string => 'On '.number_format($record->sales()['discounted_tickets']).' '.str('ticket')->plural($record->sales()['discounted_tickets']).'. At full price, sales would be '.$record->sales()['full_price_value']->format()),
                        static::figure('tickets_left', 'Tickets left', fn (TicketType $record): string => $record->ticketsLeft() === null ? 'No limit' : number_format($record->ticketsLeft()))
                            ->helperText(fn (TicketType $record): string => 'Full price '.$record->unitPrice()->format()),
                    ])
                    ->columns(['default' => 2, 'lg' => 4]),
                Section::make('What people paid')
                    ->description('How many tickets went at each price. Where a coupon covered only some tickets in an order, the rest are counted at full price.')
                    ->schema([
                        RepeatableEntry::make('prices')
                            ->hiddenLabel()
                            ->state(fn (TicketType $record): array => $record->sales()['prices'])
                            ->table([
                                TableColumn::make('Price per ticket'),
                                TableColumn::make('Tickets')->alignment(Alignment::End),
                                TableColumn::make('Orders')->alignment(Alignment::End),
                                TableColumn::make('Money taken')->alignment(Alignment::End),
                                TableColumn::make('From'),
                            ])
                            ->schema([
                                TextEntry::make('price')->formatStateUsing(fn ($state): string => $state->format())->weight(FontWeight::Bold),
                                TextEntry::make('tickets')->numeric()->alignEnd(),
                                TextEntry::make('orders')->numeric()->alignEnd(),
                                TextEntry::make('revenue')->formatStateUsing(fn ($state): string => $state->format())->alignEnd(),
                                TextEntry::make('coupons'),
                            ])
                            ->placeholder('No paid tickets yet'),
                    ]),
                Section::make('Coupons used')
                    ->description('Each coupon used on a paid order for this ticket, with how many tickets it took money off.')
                    ->schema([
                        RepeatableEntry::make('coupons')
                            ->hiddenLabel()
                            ->state(fn (TicketType $record): array => $record->sales()['coupons'])
                            ->table([
                                TableColumn::make('Coupon'),
                                TableColumn::make('Terms'),
                                TableColumn::make('Orders')->alignment(Alignment::End),
                                TableColumn::make('Tickets discounted')->alignment(Alignment::End),
                                TableColumn::make('Discount given')->alignment(Alignment::End),
                                TableColumn::make('Money taken')->alignment(Alignment::End),
                            ])
                            ->schema([
                                TextEntry::make('code')->fontFamily('mono')->weight(FontWeight::Bold),
                                TextEntry::make('terms'),
                                TextEntry::make('orders')->numeric()->alignEnd(),
                                TextEntry::make('discounted_tickets')->numeric()->alignEnd(),
                                TextEntry::make('discount')->formatStateUsing(fn ($state): string => $state->format())->alignEnd(),
                                TextEntry::make('revenue')->formatStateUsing(fn ($state): string => $state->format())->alignEnd(),
                            ])
                            ->placeholder('No coupons used yet'),
                    ]),
            ]);
    }

    /**
     * One headline number, written large.
     */
    protected static function figure(string $name, string $label, \Closure $state): TextEntry
    {
        return TextEntry::make($name)
            ->label($label)
            ->state($state)
            ->size(TextSize::Large)
            ->weight(FontWeight::Bold);
    }
}

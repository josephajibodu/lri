<?php

namespace App\Filament\Pages;

use App\Enums\AdminPermission;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Ticket sales at a glance: money in, where buyers drop off, which ways to pay work, and where buyers come from.
 * Everyone who can sign in to the admin lands here, but each part only shows for roles that include it. Staff without
 * the figures, such as headset desk volunteers, get a welcome that points them to their part of the admin instead.
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    /**
     * The dashboard has its own address, so /admin can send each person to the first part of the admin they're
     * allowed to see.
     */
    protected static string $routePath = '/dashboard';

    /**
     * Open to everyone who can sign in to the admin: the figures on it check each person's roles themselves.
     */
    public static function canAccess(): bool
    {
        return auth()->user()?->roles()->exists() ?? false;
    }

    /**
     * Whether this person sees any of the figures, which is what the period picker is for.
     */
    public static function canSeeFigures(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->can(AdminPermission::ViewDashboard->value) || $user?->can(AdminPermission::ViewBalance->value));
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            HeadsetDesk::checkInScannerAction(),
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->schema([
                        Select::make('range')
                            ->label('Period')
                            ->options([
                                'today' => 'Today',
                                '7' => 'Last 7 days',
                                '30' => 'Last 30 days',
                                '90' => 'Last 90 days',
                                'all' => 'All time',
                                'custom' => 'Pick dates',
                            ])
                            ->default('all')
                            ->selectablePlaceholder(false)
                            ->live(),
                        DatePicker::make('startDate')
                            ->label('From')
                            ->visible(fn (Get $get): bool => $get('range') === 'custom'),
                        DatePicker::make('endDate')
                            ->label('To')
                            ->visible(fn (Get $get): bool => $get('range') === 'custom'),
                    ])
                    ->columns(3)
                    ->columnSpanFull()
                    ->visible(fn (): bool => static::canSeeFigures()),
            ]);
    }
}

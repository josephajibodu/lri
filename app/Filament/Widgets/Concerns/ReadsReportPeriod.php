<?php

namespace App\Filament\Widgets\Concerns;

use App\Enums\AdminPermission;
use App\Reports\ReportPeriod;
use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Read the dashboard's period filter, defaulting to all time. Only people allowed the sales dashboard see
 * these widgets.
 */
trait ReadsReportPeriod
{
    use InteractsWithPageFilters;

    public static function canView(): bool
    {
        return auth()->user()?->can(AdminPermission::ViewDashboard->value) ?? false;
    }

    protected function reportPeriod(): ReportPeriod
    {
        $range = $this->pageFilters['range'] ?? 'all';
        $today = CarbonImmutable::now(ReportPeriod::Timezone)->toDateString();

        return match ($range) {
            'all' => new ReportPeriod,
            'custom' => ReportPeriod::fromDates($this->pageFilters['startDate'] ?? null, $this->pageFilters['endDate'] ?? null),
            'today' => ReportPeriod::fromDates($today, $today),
            default => ReportPeriod::fromDates(CarbonImmutable::now(ReportPeriod::Timezone)->subDays(max(1, (int) $range) - 1)->toDateString(), $today),
        };
    }

    /**
     * The chosen period in words, such as "last 30 days", or null for all time, so a number that only covers part of
     * the sale says so.
     */
    protected function reportPeriodLabel(): ?string
    {
        $range = $this->pageFilters['range'] ?? 'all';

        if ($range === 'custom') {
            $from = $this->pageFilters['startDate'] ?? null;
            $until = $this->pageFilters['endDate'] ?? null;

            return match (true) {
                filled($from) && filled($until) => CarbonImmutable::parse($from)->format('j M').' to '.CarbonImmutable::parse($until)->format('j M'),
                filled($from) => 'since '.CarbonImmutable::parse($from)->format('j M'),
                filled($until) => 'until '.CarbonImmutable::parse($until)->format('j M'),
                default => null,
            };
        }

        return match ($range) {
            'all' => null,
            'today' => 'today',
            default => 'last '.max(1, (int) $range).' days',
        };
    }
}

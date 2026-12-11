<?php

namespace App\Filament\Widgets;

use App\Enums\AdminPermission;
use App\Filament\Pages\HeadsetDesk;
use Filament\Widgets\Widget;

/**
 * A greeting at the top of the dashboard for staff who can't see the sales figures, such as headset desk volunteers.
 * Without it their dashboard would be empty, so it says hello and points them to the parts of the admin they use.
 */
class Welcome extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.welcome';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ! $user->can(AdminPermission::ViewDashboard->value)
            && ! $user->can(AdminPermission::ViewBalance->value);
    }

    /**
     * @return array{name: string, canUseDesk: bool, deskStillHidden: bool, deskUrl: string, scannerUrl: string}
     */
    protected function getViewData(): array
    {
        $user = auth()->user();

        return [
            'name' => str($user->name)->before(' ')->toString(),
            'canUseDesk' => HeadsetDesk::canAccess(),
            'deskStillHidden' => ! HeadsetDesk::canAccess() && $user->can(AdminPermission::UseHeadsetDesk->value),
            'deskUrl' => HeadsetDesk::getUrl(),
            'scannerUrl' => route('check-in'),
        ];
    }
}

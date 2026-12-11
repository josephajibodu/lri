<?php

namespace App\Filament\Pages;

use App\Enums\AdminPermission;
use App\Settings\BarracksRegistrationSettings;
use App\Settings\HeadsetDeskSettings;
use App\Support\AdminActivity;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * The site's switches, grouped by the part of the site they belong to. They're kept in the settings table, so
 * organisers can change them here without a redeploy. Each change goes in the activity log.
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $title = 'Settings';

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 0;

    /**
     * @var array{headset_desk_open?: bool, barracks_registration_open?: bool}|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can(AdminPermission::ManageSettings->value) ?? false;
    }

    public function mount(HeadsetDeskSettings $headsetDesk, BarracksRegistrationSettings $barracksRegistration): void
    {
        $this->form->fill([
            'headset_desk_open' => $headsetDesk->open,
            'barracks_registration_open' => $barracksRegistration->open,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Headset desk')
                    ->description('Check-in itself is switched on per ticket type, on its page.')
                    ->schema([
                        Toggle::make('headset_desk_open')
                            ->label('Open the headset desk to everyone with it in their role')
                            ->helperText('While this is off, only super admins can open the headset desk and the check-in scanner.'),
                    ]),
                Section::make('Barracks permits')
                    ->schema([
                        Toggle::make('barracks_registration_open')
                            ->label('Open the barracks permit sign-up')
                            ->helperText('While this is off, the sign-up pages answer “not found” and the section is hidden from the admin. Saved sign-ups are kept.'),
                    ]),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(HeadsetDeskSettings $headsetDesk, BarracksRegistrationSettings $barracksRegistration): void
    {
        $data = $this->form->getState();

        $this->saveSwitch($headsetDesk, (bool) $data['headset_desk_open'], 'the headset desk to everyone with it in their role');
        $this->saveSwitch($barracksRegistration, (bool) $data['barracks_registration_open'], 'the barracks permit sign-up');

        Notification::make()->title('Settings saved')->success()->send();
    }

    /**
     * Save one switch, and note it in the activity log if it changed.
     */
    private function saveSwitch(HeadsetDeskSettings|BarracksRegistrationSettings $settings, bool $open, string $what): void
    {
        if ($settings->open === $open) {
            return;
        }

        $settings->open = $open;
        $settings->save();

        AdminActivity::record(($open ? 'Opened ' : 'Closed ').$what);
    }
}

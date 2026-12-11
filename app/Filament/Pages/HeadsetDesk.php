<?php

namespace App\Filament\Pages;

use App\Actions\Tickets\HandOverHeadset;
use App\Actions\Tickets\NameTicket;
use App\Actions\Tickets\SetHeadsetStatus;
use App\Enums\AdminPermission;
use App\Enums\HeadsetStatus;
use App\Enums\OrderStatus;
use App\Exceptions\TicketNotUsable;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Support\PersonName;
use App\Support\SiteSettings;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Where staff hand out headsets on the day. They find a ticket by its code, the holder's name or email, or the
 * buyer's name, email or order number; fill in the name and email of anyone the buyer didn't name; and hand over
 * one headset per paid ticket. A ticket with no name on it has nothing to check someone against, so the person has to
 * show its code, which stays hidden here until it's searched for in full. Otherwise anyone could say a buyer got them
 * a ticket and be given a spare one. Until check-in is switched on for a ticket type (on its page in the admin), the
 * desk is read-only for its tickets: they can be looked up, but nothing on them can be changed here.
 */
class HeadsetDesk extends Page implements HasTable
{
    use InteractsWithTable;

    /**
     * The search, kept in the address. A ticket's QR code links here with its code as the search, so scanning it
     * with a phone camera opens the desk on that ticket.
     */
    #[Url(as: 'search')]
    public $tableSearch = '';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $title = 'Headset desk';

    protected static string|UnitEnum|null $navigationGroup = 'Tickets';

    protected static ?int $navigationSort = 0;

    /**
     * Only super admins, until the desk is opened on the Settings page. Then, anyone whose roles include it.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (! SiteSettings::isOn(SiteSettings::HeadsetDeskOpen)) {
            return $user?->isSuperAdmin() ?? false;
        }

        return $user?->can(AdminPermission::UseHeadsetDesk->value) ?? false;
    }

    /**
     * Whether the signed-in person can change this ticket at the desk right now: only once check-in has been switched
     * on for its ticket type. Until then, no headset can be handed out and no name changed on it.
     */
    public static function canChangeTickets(Ticket $ticket): bool
    {
        return $ticket->isCheckInOpen() && static::canAccess();
    }

    /**
     * A button to the check-in scanner, for anyone who can use the desk. The dashboard and the orders list have it too.
     * It opens in a new tab, so the page it was opened from stays where it was.
     */
    public static function checkInScannerAction(): Action
    {
        return Action::make('checkInScanner')
            ->label('Check-in scanner')
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->url(fn (): string => route('check-in'), shouldOpenInNewTab: true)
            ->visible(fn (): bool => static::canAccess());
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            static::checkInScannerAction()->color('primary'),
        ];
    }

    public function getSubheading(): string
    {
        $paid = Ticket::query()->whereRelation('order', 'status', OrderStatus::Paid);
        $handedOut = (clone $paid)->whereNotNull('checked_in_at')->count();

        return number_format($handedOut).' of '.number_format($paid->count()).' headsets handed out';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make('Read-only until check-in opens')
                ->description('You can look tickets up, but headsets can’t be handed out and names can’t be changed here yet.')
                ->warning()
                ->visible(fn (): bool => ! TicketType::isCheckInOpenForAny()),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Ticket::query()->with([
                'checkedInBy',
                'returnedBy',
                'ticketType',
                'order' => fn (Relation $query) => $query->withCount(['tickets as unnamed_tickets_count' => fn (Builder $query): Builder => $query
                    ->where(fn (Builder $query): Builder => $query->whereNull('holder_name')->orWhereNull('holder_email'))]),
            ]))
            ->defaultSort('id')
            ->defaultGroup(
                Group::make('order.reference')
                    ->label('Order')
                    ->getTitleFromRecordUsing(fn (Ticket $record): string => $record->order->reference.' · bought by '.$record->order->buyer_name)
                    ->titlePrefixedWithLabel(false),
            )
            ->groupingSettingsHidden()
            ->searchPlaceholder('Code, name, email or order number')
            ->columns([
                TextColumn::make('code')
                    ->label('Ticket')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->formatStateUsing(fn (string $state, Ticket $record): string => $record->isNamed() || $this->isCodeOf($record, $this->tableSearch) ? $state : '••••-••••')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->orWhereRaw(
                        "replace(code, '-', '') like ?",
                        ['%'.strtoupper(str_replace(['-', ' '], '', $search)).'%'],
                    )),
                TextColumn::make('holder_name')
                    ->label('Holder')
                    ->placeholder('No name yet')
                    ->description(fn (Ticket $record): ?string => $record->holder_email)
                    ->searchable(['holder_name', 'holder_email']),
                TextColumn::make('order.buyer_name')
                    ->label('Bought by')
                    ->description(fn (Ticket $record): string => $record->order->buyer_email)
                    ->searchable(['buyer_name', 'buyer_email', 'reference'])
                    ->visibleFrom('md'),
                TextColumn::make('desk_status')
                    ->label('Headset')
                    ->badge()
                    ->state(fn (Ticket $record): string => match (true) {
                        $record->order->status === OrderStatus::Disputed => 'Payment disputed',
                        $record->order->status === OrderStatus::TestPayment => 'Test payment',
                        ! $record->isValid() => 'Not paid',
                        $record->isReturned() => 'Headset returned',
                        $record->isCollected() => 'Headset already given',
                        ! $record->isNamed() => 'Needs a name',
                        default => 'Paid, ready',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Not paid', 'Payment disputed', 'Test payment', 'Headset already given' => 'danger',
                        'Needs a name' => 'warning',
                        'Headset returned' => 'gray',
                        default => 'success',
                    })
                    ->description(fn (Ticket $record): ?string => match (true) {
                        $record->isReturned() => 'Returned '.$record->returned_at->timezone('Africa/Lagos')->format('j M, g:i A').($record->returnedBy ? ' to '.$record->returnedBy->name : ''),
                        $record->isCollected() => 'Given '.$record->checked_in_at->timezone('Africa/Lagos')->format('j M, g:i A').($record->checkedInBy ? ' by '.$record->checkedInBy->name : ''),
                        $record->isValid() && ! $record->isNamed() => 'Order has '.$record->order->unnamed_tickets_count.' unnamed '.str('ticket')->plural($record->order->unnamed_tickets_count),
                        default => null,
                    }),
            ])
            ->recordActions([
                Action::make('giveHeadset')
                    ->label('Give headset')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->button()
                    ->visible(fn (Ticket $record): bool => $record->isValid() && $record->isNamed() && ! $record->isCollected())
                    ->authorize(fn (Ticket $record): bool => static::canChangeTickets($record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (Ticket $record): string => 'Give a headset to '.$record->holder_name.'?')
                    ->modalDescription(fn (Ticket $record): string => 'Ticket '.$record->code.'. This ticket can’t be used for another headset after this.')
                    ->modalSubmitActionLabel('Headset given')
                    ->action(fn (Ticket $record, HandOverHeadset $handOverHeadset) => $this->giveHeadset($record, $handOverHeadset)),
                Action::make('saveAndGiveHeadset')
                    ->label('Save and give headset')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('warning')
                    ->button()
                    ->visible(fn (Ticket $record): bool => $record->isValid() && ! $record->isNamed() && ! $record->isCollected())
                    ->authorize(fn (Ticket $record): bool => static::canChangeTickets($record))
                    ->modalHeading('Who’s collecting this ticket?')
                    ->modalDescription('Ask for the ticket’s code, from their QR code or the buyer’s email or receipt. Then type in their name and email, and we’ll email them their ticket.')
                    ->fillForm(fn (Ticket $record): array => ['code' => $this->isCodeOf($record, $this->tableSearch) ? $record->code : null])
                    ->schema([
                        TextInput::make('code')
                            ->label('Ticket code')
                            ->required()
                            ->helperText('No code, no headset. The buyer can read it out from their email or receipt.')
                            ->rule(fn (Ticket $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                if (! $this->isCodeOf($record, (string) $value)) {
                                    $fail('That isn’t this ticket’s code.');
                                }
                            }),
                        ...static::holderFields(),
                    ])
                    ->modalSubmitActionLabel('Save and give headset')
                    ->action(function (Ticket $record, array $data, Action $action, NameTicket $nameTicket, HandOverHeadset $handOverHeadset): void {
                        try {
                            $record = $nameTicket->handle($record, $data['name'], $data['email']);
                        } catch (TicketNotUsable $exception) {
                            Notification::make()->title($exception->getMessage())->danger()->send();
                            $action->halt();
                        }

                        $this->giveHeadset($record, $handOverHeadset);
                    }),
                Action::make('changeName')
                    ->label('Change name')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('gray')
                    ->visible(fn (Ticket $record): bool => $record->isValid() && $record->isNamed() && ! $record->isCollected())
                    ->authorize(fn (Ticket $record): bool => static::canChangeTickets($record))
                    ->modalHeading(fn (Ticket $record): string => 'Ticket '.$record->code)
                    ->modalDescription('Fix the name or email. We’ll email them their ticket again.')
                    ->fillForm(fn (Ticket $record): array => [
                        'name' => $record->holder_name,
                        'email' => $record->holder_email,
                    ])
                    ->schema(static::holderFields())
                    ->modalSubmitActionLabel('Save')
                    ->action(function (Ticket $record, array $data, Action $action, NameTicket $nameTicket): void {
                        try {
                            $nameTicket->handle($record, $data['name'], $data['email']);
                        } catch (TicketNotUsable $exception) {
                            Notification::make()->title($exception->getMessage())->danger()->send();
                            $action->halt();
                        }

                        Notification::make()->title('Saved.')->success()->send();
                    }),
                Action::make('setHeadsetStatus')
                    ->label('Set status')
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->color('gray')
                    ->visible(fn (Ticket $record): bool => auth()->user()?->isSuperAdmin() && ($record->isValid() || $record->isCollected()))
                    ->authorize(fn (): bool => auth()->user()?->isSuperAdmin() ?? false)
                    ->modalHeading(fn (Ticket $record): string => 'Set the headset status of ticket '.$record->code)
                    ->modalDescription('For putting a mistake right. It skips the usual checks, and the change goes in the activity log.')
                    ->fillForm(fn (Ticket $record): array => ['status' => $record->headsetStatus()])
                    ->schema([
                        Radio::make('status')
                            ->label('Headset')
                            ->options(HeadsetStatus::class)
                            ->required(),
                    ])
                    ->modalSubmitActionLabel('Save')
                    ->action(function (Ticket $record, array $data, SetHeadsetStatus $setHeadsetStatus): void {
                        $status = $data['status'] instanceof HeadsetStatus ? $data['status'] : HeadsetStatus::from($data['status']);

                        $setHeadsetStatus->handle($record, $status, auth()->user());

                        Notification::make()->title('Ticket '.$record->code.' is now '.str($status->getLabel())->lcfirst().'.')->success()->send();
                    }),
            ])
            ->emptyStateHeading('No tickets found')
            ->emptyStateDescription('Try the code on their ticket, their name or email, or the name of whoever bought it.');
    }

    /**
     * The name and email of the person a ticket is for.
     *
     * @return array<TextInput>
     */
    protected static function holderFields(): array
    {
        return [
            TextInput::make('name')
                ->label('Their name')
                ->required()
                ->maxLength(120)
                ->notRegex(PersonName::NotAllowed)
                ->validationMessages(['not_regex' => PersonName::NotAllowedMessage]),
            TextInput::make('email')->label('Their email')->email()->required()->maxLength(190),
        ];
    }

    /**
     * Whether this is the ticket's code, with or without its dash, in any case.
     */
    protected function isCodeOf(Ticket $ticket, ?string $typed): bool
    {
        return str_replace('-', '', $ticket->code) === strtoupper(str_replace(['-', ' '], '', (string) $typed));
    }

    /**
     * Record the headset as given, and say how it went.
     */
    protected function giveHeadset(Ticket $ticket, HandOverHeadset $handOverHeadset): void
    {
        try {
            $handOverHeadset->handle($ticket, auth()->user());
        } catch (TicketNotUsable $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title('Headset given to '.$ticket->holder_name.'.')->success()->send();
    }
}

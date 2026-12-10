<?php

namespace App\Filament\Pages;

use App\Actions\Broadcasts\SendBroadcast;
use App\Enums\AdminPermission;
use App\Mail\Broadcasts\Broadcast;
use App\Mail\Broadcasts\BroadcastRecipient;
use App\Mail\Broadcasts\Broadcasts;
use App\Models\BroadcastSend;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Emails sent to a whole group at once, such as the final info before the run. Each one is a class listed in
 * config('lri.broadcasts'), so adding one needs no change here. Organisers can preview it, send themselves a test,
 * and send it to everyone who hasn't had it yet, or again to one person.
 */
class EventEmails extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $title = 'Event emails';

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(AdminPermission::SendEventEmails->value) ?? false;
    }

    public function getSubheading(): string
    {
        return 'Each person gets each email once. Pressing send again later only reaches people who got a ticket since. To resend it to someone, use Send to one person.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (SendBroadcast $sendBroadcast): Collection => Broadcasts::all()->map(fn (Broadcast $broadcast): array => [
                'key' => $broadcast->key(),
                'name' => $broadcast->name(),
                'description' => $broadcast->description(),
                'recipients' => $broadcast->recipients()->count(),
                'waiting' => $sendBroadcast->waiting($broadcast)->count(),
                'last_sent_at' => BroadcastSend::query()->where('broadcast', $broadcast->key())->max('created_at'),
            ]))
            ->paginated(false)
            ->emptyStateHeading('No event emails yet')
            ->emptyStateDescription('A developer adds them in config/lri.php under broadcasts.')
            ->columns([
                TextColumn::make('name')
                    ->label('Email')
                    ->weight('medium')
                    ->description(fn (array $record): string => $record['description'])
                    ->wrap(),
                TextColumn::make('recipients')
                    ->label('Goes to')
                    ->numeric()
                    ->suffix(fn (array $record): string => ' '.Str::plural('person', $record['recipients'])),
                TextColumn::make('waiting')
                    ->label('Not sent yet')
                    ->badge()
                    ->color(fn (array $record): string => $record['waiting'] > 0 ? 'warning' : 'success'),
                TextColumn::make('last_sent_at')
                    ->label('Last sent')
                    ->dateTime('j M, g:i A', 'Africa/Lagos')
                    ->placeholder('Never'),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label('Preview')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (array $record): string => $record['name'])
                    ->modalContent(function (array $record): View {
                        $broadcast = $this->broadcast($record);
                        $mail = $broadcast->mailFor($broadcast->sampleRecipient());

                        return view('filament.event-emails.preview', [
                            'subject' => $mail->envelope()->subject,
                            'html' => $mail->render(),
                        ]);
                    })
                    ->modalWidth(Width::FourExtraLarge)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                ActionGroup::make([
                    Action::make('sendTest')
                        ->label('Send me a test')
                        ->icon(Heroicon::OutlinedBeaker)
                        ->modalHeading('Send a test copy')
                        ->modalDescription('It’s filled in for a made-up ticket holder, and doesn’t count as sent.')
                        ->schema([
                            TextInput::make('email')
                                ->label('Send it to')
                                ->email()
                                ->required()
                                ->default(fn (): ?string => auth()->user()?->email),
                        ])
                        ->modalSubmitActionLabel('Send test')
                        ->action(function (array $record, array $data, SendBroadcast $sendBroadcast): void {
                            $sendBroadcast->sendTest($this->broadcast($record), $data['email']);

                            Notification::make()->title("Test sent to {$data['email']}")->success()->send();
                        }),
                    Action::make('sendToOne')
                        ->label('Send to one person')
                        ->icon(Heroicon::OutlinedUser)
                        ->modalHeading(fn (array $record): string => "Send “{$record['name']}” to one person")
                        ->modalDescription('They get their real email, with their own tickets, even if they’ve had it already.')
                        ->schema([
                            Select::make('email')
                                ->label('Person')
                                ->searchable()
                                ->required()
                                ->options(function (array $record, SendBroadcast $sendBroadcast): array {
                                    $broadcast = $this->broadcast($record);
                                    $waiting = $sendBroadcast->waiting($broadcast)->map(fn (BroadcastRecipient $recipient): string => $recipient->key())->flip();

                                    return $broadcast->recipients()
                                        ->mapWithKeys(fn (BroadcastRecipient $recipient): array => [
                                            $recipient->key() => trim(($recipient->name ?? '').' · '.$recipient->email, ' ·').($waiting->has($recipient->key()) ? '' : ' (already sent)'),
                                        ])
                                        ->all();
                                }),
                        ])
                        ->modalSubmitActionLabel('Send')
                        ->action(function (array $record, array $data, SendBroadcast $sendBroadcast): void {
                            if (! $sendBroadcast->sendToOne($this->broadcast($record), $data['email'])) {
                                Notification::make()->title('That person isn’t on this email’s list')->danger()->send();

                                return;
                            }

                            Notification::make()->title("On its way to {$data['email']}")->success()->send();
                        }),
                    Action::make('send')
                        ->label(fn (array $record): string => 'Send to '.$record['waiting'].' '.Str::plural('person', $record['waiting']))
                        ->icon(Heroicon::OutlinedPaperAirplane)
                        ->color('primary')
                        ->disabled(fn (array $record): bool => $record['waiting'] === 0)
                        ->requiresConfirmation()
                        ->modalHeading(fn (array $record): string => "Send “{$record['name']}”?")
                        ->modalDescription(fn (array $record): string => $record['waiting'] === $record['recipients']
                            ? "It goes to all {$record['waiting']} ".Str::plural('person', $record['waiting']).' now. This can’t be undone.'
                            : "It goes to the {$record['waiting']} ".Str::plural('person', $record['waiting']).' who haven’t had it yet. Everyone else already has it. This can’t be undone.')
                        ->modalSubmitActionLabel('Send')
                        ->action(function (array $record, SendBroadcast $sendBroadcast): void {
                            $sent = $sendBroadcast->handle($this->broadcast($record));

                            Notification::make()
                                ->title($sent === 0 ? 'Nobody was waiting for it' : "On its way to {$sent} ".Str::plural('person', $sent))
                                ->status($sent === 0 ? 'warning' : 'success')
                                ->send();
                        }),
                ])->label('Send')->icon(Heroicon::OutlinedPaperAirplane)->button()->color('primary'),
            ]);
    }

    /**
     * The event email a table row stands for.
     *
     * @param  array{key: string}  $record
     */
    private function broadcast(array $record): Broadcast
    {
        return Broadcasts::find($record['key']) ?? abort(404);
    }
}

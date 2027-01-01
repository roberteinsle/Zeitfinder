<?php

namespace App\Filament\Resources\InvitationRequests;

use App\Filament\Resources\InvitationRequests\Pages\ManageInvitationRequests;
use App\Models\User;
use App\Modules\Accounts\Actions\DeleteInvitationRequest;
use App\Modules\Accounts\Actions\RejectInvitationRequest;
use App\Modules\Accounts\Actions\SendInvitation;
use App\Modules\Accounts\Enums\InvitationStatus;
use App\Modules\Accounts\Models\InvitationRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class InvitationRequestResource extends Resource
{
    protected static ?string $model = InvitationRequest::class;

    protected static ?string $slug = 'einladungen';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $recordTitleAttribute = 'email';

    protected static ?string $modelLabel = 'Einladungsanfrage';

    protected static ?string $pluralModelLabel = 'Einladungen';

    protected static ?int $navigationSort = 15;

    public static function getNavigationBadge(): ?string
    {
        $open = InvitationRequest::query()->where('status', InvitationStatus::Pending)->count();

        return $open > 0 ? (string) $open : null;
    }

    /**
     * @return Builder<InvitationRequest>
     */
    public static function getEloquentQuery(): Builder
    {
        // Whoever has not confirmed the address yet stays out of the list.
        return InvitationRequest::query()->where('status', '!=', InvitationStatus::Unconfirmed);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('requested_at', 'desc')
            ->emptyStateHeading(__('Keine Anfragen'))
            ->columns([
                TextColumn::make('requested_at')->label(__('Angefragt'))->dateTime('d.m.Y', 'Europe/Berlin')->sortable(),
                TextColumn::make('last_name')->label(__('Name'))->searchable(['first_name', 'last_name', 'email'])
                    ->formatStateUsing(fn (InvitationRequest $record) => $record->fullName())
                    ->description(fn (InvitationRequest $record) => implode(' · ', array_filter([$record->email, $record->phone])))->wrap(),
                TextColumn::make('message')->label(__('Woher kennt ihr euch?'))->wrap(),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (InvitationStatus $state) => $state->label())
                    ->color(fn (InvitationStatus $state) => match ($state) {
                        InvitationStatus::Pending => 'warning',
                        InvitationStatus::Invited => 'success',
                        InvitationStatus::Rejected, InvitationStatus::Unconfirmed => 'gray',
                    })
                    ->description(fn (InvitationRequest $record) => $record->expires_at !== null
                        ? __('Link gültig bis :date', ['date' => $record->expires_at->timezone('Europe/Berlin')->format('d.m.Y')]) : null),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))
                    ->options(collect([InvitationStatus::Pending, InvitationStatus::Invited, InvitationStatus::Rejected])->mapWithKeys(fn (InvitationStatus $s) => [$s->value => $s->label()])->all()),
            ])
            ->recordActions([
                Action::make('invite')
                    ->label(fn (InvitationRequest $record) => $record->status === InvitationStatus::Invited ? __('Erneut senden') : __('Einladung senden'))
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription(fn (InvitationRequest $record) => __('Der Link geht an :email. Er gilt einmal und :days Tage.', ['email' => $record->email, 'days' => (int) config('zeitfinder.invitation_ttl_days')]))
                    ->action(fn (InvitationRequest $record) => self::invite($record)),
                Action::make('reject')
                    ->label(__('Ablehnen'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription(__('Die Person bekommt keine Nachricht. Die Anfrage wird nach :days Tagen gelöscht.', ['days' => (int) config('zeitfinder.invitation_retention_days')]))
                    ->hidden(fn (InvitationRequest $record) => $record->status === InvitationStatus::Rejected)
                    ->action(fn (InvitationRequest $record) => app(RejectInvitationRequest::class)(self::actor(), $record)),
                DeleteAction::make()->iconButton()
                    ->tooltip(__('Anfrage löschen'))
                    ->modalHeading(__('Anfrage löschen?'))
                    ->modalDescription(fn (InvitationRequest $record) => __('Die Anfrage von :name wird endgültig gelöscht, ein schon gesendeter Link gilt dann nicht mehr. Mit :email kann sofort neu angefragt werden.', ['name' => $record->fullName(), 'email' => $record->email]))
                    ->modalSubmitActionLabel(__('Anfrage löschen'))
                    ->using(function (InvitationRequest $record): bool {
                        app(DeleteInvitationRequest::class)(self::actor(), $record);

                        return true;
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageInvitationRequests::route('/'),
        ];
    }

    private static function invite(InvitationRequest $record): void
    {
        try {
            $sent = app(SendInvitation::class)(self::actor(), $record);
        } catch (ValidationException $e) {
            Notification::make()->title($e->getMessage())->warning()->send();

            return;
        }

        $sent
            ? Notification::make()->title(__('Einladung gesendet'))->success()->send()
            : Notification::make()->title(__('Die E-Mail konnte nicht gesendet werden.'))->body(__('Die Anfrage ist unverändert. Der Grund steht im Server-Protokoll.'))->danger()->send();
    }

    private static function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}

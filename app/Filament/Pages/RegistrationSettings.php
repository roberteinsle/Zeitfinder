<?php

namespace App\Filament\Pages;

use App\Enums\RegistrationMode;
use App\Models\RegistrationSetting;
use App\Models\User;
use App\Modules\Accounts\Actions\UpdateRegistrationSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

/**
 * @property-read Schema $form
 */
class RegistrationSettings extends Page
{
    protected static ?string $slug = 'registrierung';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?string $navigationLabel = 'Registrierung';

    protected static ?string $title = 'Registrierung';

    protected static ?int $navigationSort = 90;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('update', RegistrationSetting::current()) ?? false;
    }

    public function mount(): void
    {
        $settings = RegistrationSetting::current();
        $this->form->fill(['mode' => $settings->mode->value, 'host_name' => $settings->host_name]);
    }

    public function form(Schema $schema): Schema
    {
        $modes = collect(RegistrationMode::cases());

        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('Wer bekommt ein Konto?'))
                    ->description(__('Bestehende Konten und laufende Umfragen bleiben unverändert. Abstimmen geht immer ohne Konto.'))
                    ->schema([
                        Radio::make('mode')->label(__('Registrierung'))->required()
                            ->options($modes->mapWithKeys(fn (RegistrationMode $mode) => [$mode->value => $mode->label()])->all())
                            ->descriptions($modes->mapWithKeys(fn (RegistrationMode $mode) => [$mode->value => $mode->description()])->all())
                            ->rule(Rule::enum(RegistrationMode::class)),
                        TextInput::make('host_name')->label(__('Name in der Frage „Woher kennst du …?“'))->maxLength(80)
                            ->placeholder((string) config('zeitfinder.credit.name') ?: null)
                            ->helperText(__('Steht im Formular „Einladung anfragen“. Leer: Name aus der Fußzeile, sonst „uns“.')),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label(__('Speichern'))->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $data = $this->form->getState();
        app(UpdateRegistrationSettings::class)($user, RegistrationMode::from($data['mode']), $data['host_name'] ?? null);

        Notification::make()->title(__('Gespeichert'))->success()->send();
    }
}

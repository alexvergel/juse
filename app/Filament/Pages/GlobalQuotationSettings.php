<?php

namespace App\Filament\Pages;

use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyMembership;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\QuotationSetting;
use App\Models\User;
use App\Services\ApiPeruClient;
use App\Services\ApiPeruException;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

/**
 * @property-read Schema $form
 */
class GlobalQuotationSettings extends Page
{
    protected static ?string $slug = 'configuracion';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Configuración';

    protected static string|\UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Configuración';

    protected string $view = 'filament.pages.global-quotation-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public string $exchangeDate = '';

    public string $exchangePassword = '';

    public ?string $exchangeRateError = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    public function mount(): void
    {
        $this->exchangeDate = now()->toDateString();
        $this->form->fill(QuotationSetting::current()->attributesToArray());

        $user = Filament::auth()->user();
        $cachedRate = $user instanceof User
            ? session()->get("api-peru.exchange-rate.{$user->getKey()}")
            : null;

        if (
            is_array($cachedRate)
            && is_string($cachedRate['date'] ?? null)
            && is_string($cachedRate['sell'] ?? null)
        ) {
            $this->exchangeDate = $cachedRate['date'];
            $this->data['exchange_rate'] = $cachedRate['sell'];
        }
    }

    public function lookupExchangeRate(ApiPeruClient $apiPeruClient): void
    {
        abort_unless(static::canAccess(), 403);

        $password = $this->exchangePassword;
        $this->exchangePassword = '';
        $this->exchangeRateError = null;
        $this->resetErrorBag('exchangeDate');
        $this->resetErrorBag('exchangePassword');
        $this->validate([
            'exchangeDate' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $user = Filament::auth()->user();

        if (
            ! $user instanceof User
            || $password === ''
            || ! Hash::check($password, $user->getAuthPassword())
        ) {
            $this->addError('exchangePassword', 'La contraseña no es correcta. No se realizó ninguna consulta a API Perú.');

            return;
        }

        try {
            $exchangeRate = $apiPeruClient->lookupExchangeRate($this->exchangeDate);
        } catch (ApiPeruException $exception) {
            $this->exchangeRateError = $exception->getMessage();

            return;
        }

        $this->data['exchange_rate'] = $exchangeRate['sell'];
        session()->put("api-peru.exchange-rate.{$user->getKey()}", [
            'date' => $this->exchangeDate,
            'sell' => $exchangeRate['sell'],
        ]);

        Notification::make()
            ->success()
            ->title('Tipo de cambio consultado')
            ->body("Se cargó la venta de USD para {$exchangeRate['date']}. Guarda la configuración para aplicar el valor.")
            ->send();
    }

    protected function getViewData(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $recentActivity = Activity::query()
            ->with('causer')
            ->latest('created_at')
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(static function (Activity $activity): array {
                $event = match ($activity->event) {
                    'created' => 'creó',
                    'deleted' => 'eliminó',
                    default => 'actualizó',
                };
                $subject = match ($activity->subject_type) {
                    Company::class => 'una empresa',
                    CompanyClient::class, CompanyMembership::class => 'un registro de empresa',
                    CompanyProduct::class => 'una asignación de producto',
                    MasterProduct::class => 'un producto o repuesto',
                    User::class => 'un usuario',
                    default => 'un registro',
                };

                return [
                    'description' => "{$event} {$subject}",
                    'actor' => $activity->causer instanceof User ? $activity->causer->name : 'Sistema',
                    'created_at' => $activity->created_at,
                ];
            });

        return [
            'recentActivity' => $recentActivity,
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    TextInput::make('quotation_layout')
                        ->label('Distribución de cotización')
                        ->maxLength(255)
                        ->nullable(),
                    TextInput::make('exchange_rate')
                        ->label('Tipo de cambio (S/ por USD)')
                        ->numeric()
                        ->step('0.000001')
                        ->minValue(0.000001)
                        ->rules(['decimal:0,6'])
                        ->helperText('Soles por cada dólar estadounidense. Se muestra como solo lectura al crear una valorización.')
                        ->required(),
                    TextInput::make('tax_rate')
                        ->label('IGV (%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->required(),
                    TextInput::make('product_block_days')
                        ->label('Días de bloqueo por cliente y producto')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(65535)
                        ->required(),
                ])
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Guardar cambios')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();

        DB::transaction(function () use ($data): void {
            $settings = QuotationSetting::current();
            $settings->fill($data)->save();
            $settings->syncCompanies();
        });

        session()->forget('api-peru.exchange-rate.'.Filament::auth()->id());

        Notification::make()
            ->success()
            ->title('Configuración actualizada')
            ->send();
    }
}

<?php

namespace App\Filament\Pages;

use App\Exports\AuditLogExport;
use App\Models\Company;
use App\Models\QuotationSetting;
use App\Models\User;
use App\Services\ApiPeruClient;
use App\Services\ApiPeruException;
use App\Services\AuditLogFormatter;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * @property-read Schema $form
 */
class GlobalQuotationSettings extends Page
{
    use WithPagination;

    private const AVAILABLE_SECTIONS = ['cotizacion', 'apis', 'backups', 'auditoria'];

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

    public string $activeSection = 'cotizacion';

    public string $exchangeDate = '';

    public string $exchangePassword = '';

    public ?string $exchangeRateError = null;

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?string $actor = null;

    public ?string $subjectType = null;

    public ?string $event = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    #[Locked]
    public array $originalSettings = [];

    #[Locked]
    public array $review = [];

    private const FIELDS = ['exchange_rate' => 'Tipo de cambio', 'tax_rate' => 'IGV (%)', 'product_block_days' => 'Días de bloqueo'];

    public function mount(): void
    {
        if ($this->activeSection === 'api-peru') {
            $this->activeSection = 'apis';
        }

        if (! in_array($this->activeSection, self::AVAILABLE_SECTIONS, true)) {
            $this->activeSection = 'cotizacion';
        }

        $this->exchangeDate = now()->toDateString();
        $this->originalSettings = QuotationSetting::current()->only(array_keys(self::FIELDS));
        $this->form->fill($this->originalSettings);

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

        $activities = $this->displayActivitiesQuery()->paginate(25);

        $subjectTypes = Activity::query()
            ->distinct('subject_type')
            ->pluck('subject_type')
            ->filter()
            ->mapWithKeys(fn (string $type): array => [
                $type => AuditLogFormatter::subjectTypeLabel($type),
            ])
            ->all();

        $events = Activity::query()
            ->distinct('event')
            ->pluck('event')
            ->filter()
            ->mapWithKeys(fn (string $event): array => [
                $event => AuditLogFormatter::eventFilterLabel($event),
            ])
            ->all();

        return [
            'settingHistory' => $this->history()->with('causer')->latest('id')->limit(10)->get(),
            'exchangeRateHistory' => $this->exchangeRateHistoryData(),
            'apiIntegrations' => $this->apiIntegrationsData(),
            'companyCount' => Company::count(),
            'fieldNames' => self::FIELDS,
            'activities' => $activities,
            'subjectTypes' => $subjectTypes,
            'events' => $events,
        ];
    }

    /**
     * @return list<array{
     *     key: string,
     *     name: string,
     *     accountTitle: string,
     *     description: string,
     *     configured: bool,
     *     capabilities: list<string>,
     *     usedIn: string,
     *     portalUrl: string,
     *     portalLabel: string
     * }>
     */
    private function apiIntegrationsData(): array
    {
        return [
            [
                'key' => 'apiperu',
                'name' => 'API Perú',
                'accountTitle' => 'Cuenta de API Perú',
                'description' => 'Servicio principal para consultar el tipo de cambio oficial SUNAT y validar documentos.',
                'configured' => filled(config('services.apiperu.key')),
                'capabilities' => ['Tipo de cambio SUNAT', 'Consulta RUC', 'Consulta DNI'],
                'usedIn' => 'Configuración de cotización, Empresas y Clientes',
                'portalUrl' => 'https://apiperu.pe/login',
                'portalLabel' => 'Abrir panel API Perú',
            ],
            [
                'key' => 'migo',
                'name' => 'MIGO',
                'accountTitle' => 'Cuenta de MIGO',
                'description' => 'Servicio integrado para consulta y validación de contribuyentes y personas.',
                'configured' => filled(config('services.migo.key')),
                'capabilities' => ['Consulta RUC', 'Consulta DNI', 'Datos de contribuyente'],
                'usedIn' => 'Empresas, Clientes y registro de entidades',
                'portalUrl' => 'https://migo.pe',
                'portalLabel' => 'Abrir portal MIGO',
            ],
        ];
    }

    /**
     * @return array{
     *     current: float,
     *     points: list<array{
     *         id: int|string,
     *         timestamp: int,
     *         dateLabel: string,
     *         fullDate: string,
     *         rate: float,
     *         previousRate: float|null,
     *         delta: float|null,
     *         causer: string
     *     }>,
     *     tableRows: list<array{
     *         id: int,
     *         date: string,
     *         previousRate: float|null,
     *         rate: float,
     *         delta: float|null,
     *         causer: string
     *     }>
     * }
     */
    private function exchangeRateHistoryData(): array
    {
        $currentRate = (float) QuotationSetting::current()->exchange_rate;

        $records = $this->history()
            ->with('causer')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $points = [];
        $tableRows = [];

        foreach ($records as $record) {
            $before = $record->properties['before'] ?? [];
            $after = $record->properties['after'] ?? [];

            if (! array_key_exists('exchange_rate', $after)) {
                continue;
            }

            $newRate = (float) $after['exchange_rate'];
            $oldRate = array_key_exists('exchange_rate', $before) && $before['exchange_rate'] !== null
                ? (float) $before['exchange_rate']
                : null;

            if ($oldRate !== null && abs($newRate - $oldRate) < 0.000001) {
                continue;
            }

            if ($points === [] && $oldRate !== null) {
                $seedTime = $record->created_at?->copy()->subMinute() ?? now()->subMinute();
                $points[] = [
                    'id' => 'seed-'.$record->id,
                    'timestamp' => $seedTime->getTimestampMs(),
                    'dateLabel' => $seedTime->translatedFormat('j M'),
                    'fullDate' => $seedTime->format('d/m/Y H:i'),
                    'rate' => $oldRate,
                    'previousRate' => null,
                    'delta' => null,
                    'causer' => 'Valor inicial',
                ];
            }

            $delta = $oldRate !== null ? round($newRate - $oldRate, 6) : null;
            $causer = $record->causer?->name ?? 'Sistema';
            $createdAt = $record->created_at ?? now();

            $points[] = [
                'id' => $record->id,
                'timestamp' => $createdAt->getTimestampMs(),
                'dateLabel' => $createdAt->translatedFormat('j M'),
                'fullDate' => $createdAt->format('d/m/Y H:i'),
                'rate' => $newRate,
                'previousRate' => $oldRate,
                'delta' => $delta,
                'causer' => $causer,
            ];

            $tableRows[] = [
                'id' => $record->id,
                'date' => $createdAt->format('d/m/Y H:i'),
                'previousRate' => $oldRate,
                'rate' => $newRate,
                'delta' => $delta,
                'causer' => $causer,
            ];
        }

        if ($points === []) {
            $now = now();
            $points[] = [
                'id' => 'current',
                'timestamp' => $now->getTimestampMs(),
                'dateLabel' => $now->translatedFormat('j M'),
                'fullDate' => $now->format('d/m/Y H:i'),
                'rate' => $currentRate,
                'previousRate' => null,
                'delta' => null,
                'causer' => 'Vigente',
            ];
        }

        return [
            'current' => $currentRate,
            'points' => $points,
            'tableRows' => array_reverse($tableRows),
        ];
    }

    public function export(): BinaryFileResponse
    {
        abort_unless(static::canAccess(), 403);

        return Excel::download(
            new AuditLogExport($this->queryForFilters(
                $this->validate($this->filterRules(), $this->filterMessages()),
            )),
            'auditoria.xlsx',
        );
    }

    public function clearFilters(): void
    {
        $this->dateFrom = null;
        $this->dateTo = null;
        $this->actor = null;
        $this->subjectType = null;
        $this->event = null;

        foreach (array_keys($this->filterRules()) as $property) {
            $this->resetErrorBag($property);
        }

        $this->resetPage();
    }

    public function updated(string $property): void
    {
        if ($property === 'activeSection') {
            if ($this->activeSection === 'api-peru') {
                $this->activeSection = 'apis';
            }

            if (! in_array($this->activeSection, self::AVAILABLE_SECTIONS, true)) {
                $this->activeSection = 'cotizacion';
            }

            return;
        }

        if (! array_key_exists($property, $this->filterRules())) {
            return;
        }

        $this->resetPage();
        $this->validateOnly($property, $this->filterRules(), $this->filterMessages());
    }

    /**
     * @return array{
     *     dateFrom: list<string>,
     *     dateTo: list<string>,
     *     actor: list<string>,
     *     subjectType: list<string>,
     *     event: list<string>
     * }
     */
    private function filterRules(): array
    {
        return [
            'dateFrom' => ['nullable', 'date'],
            'dateTo' => ['nullable', 'date'],
            'actor' => ['nullable', 'string', 'max:255'],
            'subjectType' => ['nullable', 'string', 'max:255'],
            'event' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function filterMessages(): array
    {
        return [
            'dateFrom.date' => 'Ingresa una fecha inicial válida.',
            'dateTo.date' => 'Ingresa una fecha final válida.',
            'actor.max' => 'El usuario no puede superar los 255 caracteres.',
        ];
    }

    private function displayActivitiesQuery(): Builder
    {
        $validator = Validator::make($this->filterData(), $this->filterRules(), $this->filterMessages());

        if ($validator->fails()) {
            return Activity::query()->whereRaw('1 = 0');
        }

        return $this->queryForFilters($validator->validated());
    }

    /**
     * @return array{
     *     dateFrom: ?string,
     *     dateTo: ?string,
     *     actor: ?string,
     *     subjectType: ?string,
     *     event: ?string
     * }
     */
    private function filterData(): array
    {
        return [
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
            'actor' => $this->actor,
            'subjectType' => $this->subjectType,
            'event' => $this->event,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function queryForFilters(array $filters): Builder
    {
        $query = Activity::query()
            ->with('causer')
            ->latest('created_at')
            ->latest('id');

        if (filled($filters['dateFrom'])) {
            $query->whereDate('created_at', '>=', $filters['dateFrom']);
        }

        if (filled($filters['dateTo'])) {
            $query->whereDate('created_at', '<=', $filters['dateTo']);
        }

        if (filled($filters['actor'])) {
            $actor = $filters['actor'];

            $query->whereHas('causer', function (Builder $query) use ($actor): void {
                $query->where('first_names', 'like', "%{$actor}%")
                    ->orWhere('paternal_surname', 'like', "%{$actor}%")
                    ->orWhere('email', 'like', "%{$actor}%");
            });
        }

        if (filled($filters['subjectType'])) {
            $query->where('subject_type', $filters['subjectType']);
        }

        if (filled($filters['event'])) {
            $query->where('event', $filters['event']);
        }

        return $query;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    TextInput::make('exchange_rate')
                        ->label('Tipo de cambio (S/ por USD)')
                        ->numeric()
                        ->step('0.000001')
                        ->minValue(0.000001)
                        ->rules(['decimal:0,6'])
                        ->helperText('Soles por cada dólar estadounidense.')
                        ->columnSpanFull()
                        ->required(),
                    TextInput::make('tax_rate')
                        ->label('IGV (%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->required(),
                    TextInput::make('product_block_days')
                        ->label('Días de bloqueo')
                        ->helperText('Por cliente y producto.')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(65535)
                        ->required(),
                ])
                    ->columns(['default' => 1, 'sm' => 2])
                    ->livewireSubmitHandler('reviewChanges')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Revisar cambios')
                                ->submit('reviewChanges')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    private function history()
    {
        return Activity::query()->where('log_name', 'configuracion')->where('subject_type', QuotationSetting::class)->where('subject_id', 1);
    }

    public function restoreVersion(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $prior = $this->history()->findOrFail($id)->properties['before'];
        $this->data = $prior;
        $this->form->fill($prior);
        $this->review = [];
        Notification::make()->title('Valores anteriores cargados. Revísalos antes de confirmar.')->send();
    }

    public function reviewChanges(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->review = $this->form->getState();
    }

    public function cancelReview(): void
    {
        $this->review = [];
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();

        if (! $this->review || $this->review != $data) {
            $this->review = [];
            Notification::make()->warning()->title('Revisa los valores actuales antes de confirmar.')->send();

            return;
        }

        DB::transaction(function () use ($data): void {
            $settings = QuotationSetting::query()->lockForUpdate()->findOrFail(1);
            if ($settings->only(array_keys(self::FIELDS)) !== $this->originalSettings) {
                throw ValidationException::withMessages(['data.exchange_rate' => 'Otro administrador cambió los valores. Recarga la página para revisarlos.']);
            }
            $settings->fill($data)->save();
            $settings->syncCompanies();
            $after = $settings->refresh()->only(array_keys(self::FIELDS));
            activity('configuracion')->performedOn($settings)->causedBy(auth()->user())
                ->withProperties(['before' => $this->originalSettings, 'after' => $after])
                ->log('Actualizó los parámetros globales de cotización');
            $this->originalSettings = $after;
        });

        $this->review = [];
        $this->form->fill($this->originalSettings);

        session()->forget('api-peru.exchange-rate.'.Filament::auth()->id());

        Notification::make()
            ->success()
            ->title('Configuración actualizada')
            ->send();
    }
}

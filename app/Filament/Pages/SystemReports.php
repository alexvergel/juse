<?php

namespace App\Filament\Pages;

use App\Exports\SystemReportExport;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as LaravelValidator;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemReports extends Page
{
    use WithPagination;

    private const PDF_RECORD_LIMIT = 500;

    private const DATE_RANGE_ERROR = 'La fecha final debe ser igual o posterior a la fecha inicial.';

    protected static ?string $slug = 'reportes';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $navigationLabel = 'Reportes';

    protected static ?int $navigationSort = 7;

    protected static ?string $title = 'Reportes';

    protected string $view = 'filament.pages.system-reports';

    public string $reportType = 'companies';

    public string $status = 'all';

    public ?string $companyId = null;

    /** @var list<int|string> */
    public array $companyIds = [];

    public bool $completeData = false;

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public string $search = '';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    protected function getViewData(): array
    {
        $validator = $this->filterValidator();
        $filters = $validator->passes() ? $validator->validated() : null;
        $reportType = $this->safeReportType();

        $query = $filters === null
            ? $this->emptyReportQuery($reportType)
            : $this->queryForFilters($filters);
        $resultCount = (clone $query)->count();
        $records = (clone $query)->paginate(15);
        $filterSummary = $filters === null ? [] : $this->filterSummary($filters);
        $export = new SystemReportExport(
            $reportType,
            clone $query,
            $filterSummary,
            $this->completeData,
        );
        $rows = $records->getCollection()
            ->map(fn (Model $record): array => $export->displayValues($record));

        return [
            'reportTypes' => SystemReportExport::reportTypes(),
            'reportTitle' => SystemReportExport::reportTypes()[$reportType],
            'statusOptions' => self::statusOptions($reportType),
            'companies' => Company::query()->newestRegistrations()->get(['id', 'legal_name']),
            'columns' => SystemReportExport::columnHeadings($reportType, $this->completeData),
            'rows' => $rows,
            'records' => $records,
            'resultCount' => $resultCount,
            'filterSummary' => $filterSummary,
            'filtersAreValid' => $filters !== null,
            'canExportPdf' => $resultCount <= self::PDF_RECORD_LIMIT,
            'pdfRecordLimit' => self::PDF_RECORD_LIMIT,
            'completeData' => $this->completeData,
        ];
    }

    public function exportExcel(): BinaryFileResponse
    {
        abort_unless(static::canAccess(), 403);

        $filters = $this->validatedFilters();
        $reportType = $filters['reportType'];

        $export = new SystemReportExport(
            $reportType,
            $this->queryForFilters($filters),
            $this->filterSummary($filters),
            $filters['completeData'],
        );

        return Excel::download($export, $this->filename($reportType, 'xlsx'));
    }

    public function exportPdf(?int $part = null): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        $filters = $this->validatedFilters();
        $reportType = $filters['reportType'];

        $query = $this->queryForFilters($filters);
        $resultCount = (clone $query)->count();

        if ($part !== null && $filters['completeData'] && $resultCount > self::PDF_RECORD_LIMIT) {
            abort_unless($part >= 1 && $part <= (int) ceil($resultCount / self::PDF_RECORD_LIMIT), 422);
            $query->forPage($part, self::PDF_RECORD_LIMIT);
            $resultCount = min(self::PDF_RECORD_LIMIT, $resultCount - ($part - 1) * self::PDF_RECORD_LIMIT);
        }
        if ($resultCount > self::PDF_RECORD_LIMIT) {
            throw ValidationException::withMessages([
                'reportType' => 'El PDF admite hasta '.number_format(self::PDF_RECORD_LIMIT).' registros. Ajusta los filtros o usa Excel para exportar todos los resultados.',
            ]);
        }

        $export = new SystemReportExport(
            $reportType,
            clone $query,
            $this->filterSummary($filters),
            $filters['completeData'],
        );
        $rows = $query->get()
            ->map(fn (Model $record): array => $export->pdfValues($record))
            ->all();

        $pdf = Pdf::loadView('exports.system-report-pdf', [
            'reportTitle' => SystemReportExport::reportTypes()[$reportType],
            'generatedAt' => now()->format('d/m/Y H:i'),
            'filterSummary' => $this->filterSummary($filters),
            'columns' => SystemReportExport::pdfColumnHeadings($reportType, $filters['completeData']),
            'rows' => $rows,
            'resultCount' => $resultCount,
            'companyName' => $this->selectedCompanyName($filters),
            'systemLogo' => 'file:///'.ltrim(str_replace('\\', '/', public_path('images/junova-mark-light.svg')), '/'),
            'completeData' => $filters['completeData'],
            'reportType' => $reportType,
        ])
            ->setPaper('a4', 'portrait');

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf->output();
            },
            $this->filename($reportType.($part ? '-parte-'.$part : ''), 'pdf'),
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function period(string $range): void
    {
        $from = match ($range) {
            'today' => today(),
            'week' => today()->startOfWeek(),
            'month' => today()->startOfMonth(),
            default => abort(422),
        };
        $this->dateFrom = $from->format('Y-m-d\TH:i');
        $this->dateTo = today()->endOfDay()->format('Y-m-d\TH:i');
        $this->resetErrorBag(['dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->status = 'all';
        $this->companyId = null;
        $this->companyIds = [];
        $this->completeData = false;
        $this->dateFrom = null;
        $this->dateTo = null;
        $this->search = '';

        foreach (array_keys($this->filterRules()) as $property) {
            $this->resetErrorBag($property);
        }

        $this->resetPage();
    }

    public function updated(string $property): void
    {
        if (! array_key_exists($property, $this->filterRules())) {
            return;
        }

        if ($property === 'reportType') {
            $this->status = 'all';
            $this->resetErrorBag('status');

            if ($this->safeReportType() === 'companies') {
                $this->companyId = null;
            }

            if ($this->safeReportType() !== 'companies' || ! $this->completeData) {
                $this->companyIds = [];
            }
        }

        if ($property === 'completeData' && ! $this->completeData) {
            $this->companyIds = [];
        }

        if ($property === 'companyId' && blank($this->companyId)) {
            $this->companyId = null;
        } elseif ($property === 'dateFrom' && blank($this->dateFrom)) {
            $this->dateFrom = null;
        } elseif ($property === 'dateTo' && blank($this->dateTo)) {
            $this->dateTo = null;
        }

        $this->resetPage();
        $this->validateOnly($property, $this->filterRules(), $this->filterMessages());

        if (in_array($property, ['dateFrom', 'dateTo'], true)) {
            $validator = $this->filterValidator();

            if ($validator->errors()->has('dateTo')) {
                $this->addError('dateTo', $validator->errors()->first('dateTo'));
            } else {
                $this->resetErrorBag('dateTo');
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function filterRules(): array
    {
        return [
            'reportType' => ['required', Rule::in(array_keys(SystemReportExport::reportTypes()))],
            'status' => ['required', Rule::in(array_keys(self::statusOptions($this->safeReportType())))],
            'completeData' => ['required', 'boolean'],
            'companyId' => ['nullable', 'integer', Rule::exists('companies', 'id')],
            'companyIds' => [
                'exclude_unless:reportType,companies',
                'exclude_if:completeData,false',
                'required',
                'array',
                'min:1',
            ],
            'companyIds.*' => [
                'exclude_unless:reportType,companies',
                'exclude_if:completeData,false',
                'integer',
                'distinct',
                Rule::exists('companies', 'id'),
            ],
            'dateFrom' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'dateTo' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'search' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function filterMessages(): array
    {
        return [
            'reportType.required' => 'Selecciona un tipo de reporte.',
            'reportType.in' => 'Selecciona un tipo de reporte válido.',
            'status.required' => 'Selecciona un estado.',
            'status.in' => 'Selecciona un estado válido para este reporte.',
            'completeData.required' => 'Selecciona si deseas exportar datos completos.',
            'completeData.boolean' => 'Selecciona una opción válida para los datos completos.',
            'companyId.integer' => 'Selecciona una empresa válida.',
            'companyId.exists' => 'La empresa seleccionada ya no está disponible.',
            'companyIds.required' => 'Selecciona al menos una empresa para el detalle.',
            'companyIds.array' => 'Selecciona empresas válidas.',
            'companyIds.min' => 'Selecciona al menos una empresa para el detalle.',
            'companyIds.*.integer' => 'Selecciona empresas válidas.',
            'companyIds.*.distinct' => 'No repitas una empresa.',
            'companyIds.*.exists' => 'Una empresa seleccionada ya no está disponible.',
            'dateFrom.date_format' => 'Ingresa una fecha y hora inicial válida.',
            'dateTo.date_format' => 'Ingresa una fecha y hora final válida.',
            'search.max' => 'La búsqueda no puede superar los 120 caracteres.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function filterData(): array
    {
        return [
            'reportType' => $this->reportType,
            'status' => $this->status,
            'completeData' => $this->completeData,
            'companyId' => filled($this->companyId) ? $this->companyId : null,
            'companyIds' => $this->companyIds,
            'dateFrom' => filled($this->dateFrom) ? $this->dateFrom : null,
            'dateTo' => filled($this->dateTo) ? $this->dateTo : null,
            'search' => $this->search,
        ];
    }

    private function filterValidator(): LaravelValidator
    {
        $validator = Validator::make($this->filterData(), $this->filterRules(), $this->filterMessages());

        $validator->after(function (LaravelValidator $validator): void {
            if ($validator->errors()->hasAny(['dateFrom', 'dateTo'])) {
                return;
            }

            $dateFrom = $validator->getData()['dateFrom'] ?? null;
            $dateTo = $validator->getData()['dateTo'] ?? null;

            if (filled($dateFrom) && filled($dateTo) && $dateTo < $dateFrom) {
                $validator->errors()->add('dateTo', self::DATE_RANGE_ERROR);
            }
        });

        return $validator;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedFilters(): array
    {
        return $this->filterValidator()->validate();
    }

    private function safeReportType(): string
    {
        return array_key_exists($this->reportType, SystemReportExport::reportTypes())
            ? $this->reportType
            : 'companies';
    }

    /**
     * @return array<string, string>
     */
    private static function statusOptions(string $reportType): array
    {
        return match ($reportType) {
            'clients', 'company_clients' => [
                'all' => 'Todos los estados',
                ...MasterClient::statusOptions(),
            ],
            'companies' => [
                'all' => 'Todos los estados',
                'active' => 'Activas',
                'inactive' => 'Inactivas',
            ],
            'company_products' => [
                'all' => 'Todos los estados',
                'active' => 'Activas',
                'inactive' => 'Inactivas',
            ],
            'employees' => [
                'all' => 'Todos los estados',
                'active' => 'Aprobados',
                'inactive' => 'Pendientes',
            ],
            'areas' => [
                'all' => 'Todas las áreas',
            ],
            default => [
                'all' => 'Todos los estados',
                'active' => 'Activos',
                'inactive' => 'Inactivos',
            ],
        };
    }

    private function emptyReportQuery(string $reportType): Builder
    {
        return $this->baseReportQuery($reportType)->whereRaw('1 = 0');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function queryForFilters(array $filters): Builder
    {
        $reportType = $filters['reportType'];

        $query = (
            $reportType === 'companies'
            && $filters['completeData']
            && $filters['companyIds'] !== []
        )
            ? Company::query()->whereIn('id', $filters['companyIds'])
            : $this->baseReportQuery($reportType);

        if ($reportType === 'company_products') {
            $query->with([
                'company:id,legal_name',
                'masterProduct',
            ]);
        } elseif ($reportType === 'company_clients') {
            $query->with([
                'company:id,legal_name',
                'masterClient',
            ]);
        } elseif ($reportType === 'employees') {
            $query->with([
                'roles.area.companies:id,legal_name,tax_id',
            ]);
        } elseif ($reportType === 'areas') {
            $query->withCount('companies')->with([
                'companies' => fn (BelongsToMany $query): BelongsToMany => $query
                    ->select(['companies.id', 'companies.legal_name', 'companies.tax_id'])
                    ->withPivot(['created_at']),
            ]);
        }

        if (filled($filters['companyId'])) {
            $companyId = $filters['companyId'];

            match ($reportType) {
                'clients' => $query->whereHas(
                    'companyClients',
                    fn (Builder $companyClients): Builder => $companyClients->where('company_id', $companyId),
                ),
                'products' => $query->whereHas(
                    'companyCatalogEntries',
                    fn (Builder $companyProducts): Builder => $companyProducts->where('company_id', $companyId),
                ),
                'company_products', 'company_clients' => $query->where('company_id', $companyId),
                'employees' => $query->whereHas(
                    'roles.area.companies',
                    fn (Builder $companies): Builder => $companies->where('companies.id', $companyId),
                ),
                'areas' => $query->whereHas(
                    'companies',
                    fn (Builder $companies): Builder => $companies->where('companies.id', $companyId),
                ),
                default => null,
            };
        }

        if ($filters['status'] !== 'all') {
            match ($reportType) {
                'companies', 'products' => $query->where('is_active', $filters['status'] === 'active'),
                'company_products' => $query->where('is_active', $filters['status'] === 'active'),
                'employees' => $query->where('is_approved', $filters['status'] === 'active'),
                'clients' => $query->where('status', $filters['status']),
                'company_clients' => $query->where('status', $filters['status']),
                'areas' => null,
            };
        }

        if (filled($filters['dateFrom'])) {
            $query->where(
                'created_at',
                '>=',
                Carbon::createFromFormat('Y-m-d\TH:i', $filters['dateFrom'])->startOfMinute(),
            );
        }

        if (filled($filters['dateTo'])) {
            $query->where(
                'created_at',
                '<=',
                Carbon::createFromFormat('Y-m-d\TH:i', $filters['dateTo'])->endOfMinute(),
            );
        }

        $search = trim($filters['search']);

        if ($search !== '') {
            $this->applySearch($query, $reportType, $search);
        }

        if (in_array($reportType, ['companies', 'clients', 'company_clients'], true)) {
            return $query->newestRegistrations();
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    private function baseReportQuery(string $reportType): Builder
    {
        return match ($reportType) {
            'clients' => MasterClient::query(),
            'products' => MasterProduct::query(),
            'company_products' => CompanyProduct::query(),
            'company_clients' => CompanyClient::query(),
            'employees' => User::query(),
            'areas' => Area::query(),
            default => Company::query(),
        };
    }

    private function applySearch(Builder $query, string $reportType, string $search): void
    {
        $pattern = "%{$search}%";

        match ($reportType) {
            'companies' => $query->where(
                fn (Builder $companies): Builder => $companies
                    ->where('legal_name', 'like', $pattern)
                    ->orWhere('tax_id', 'like', $pattern),
            ),
            'clients' => $query->where(
                fn (Builder $clients): Builder => $clients
                    ->where('legal_name', 'like', $pattern)
                    ->orWhere('tax_id', 'like', $pattern),
            ),
            'products' => $query->where(
                fn (Builder $products): Builder => $products
                    ->where('code', 'like', $pattern)
                    ->orWhere('description', 'like', $pattern)
                    ->orWhere('rubro', 'like', $pattern),
            ),
            'company_products' => $query->where(
                fn (Builder $assignments): Builder => $assignments
                    ->where('company_code', 'like', $pattern)
                    ->orWhereHas(
                        'company',
                        fn (Builder $company): Builder => $company->where('legal_name', 'like', $pattern),
                    )
                    ->orWhereHas(
                        'masterProduct',
                        fn (Builder $product): Builder => $product
                            ->where('code', 'like', $pattern)
                            ->orWhere('description', 'like', $pattern),
                    ),
            ),
            'company_clients' => $query->where(
                fn (Builder $assignments): Builder => $assignments
                    ->whereHas(
                        'company',
                        fn (Builder $company): Builder => $company->where('legal_name', 'like', $pattern),
                    )
                    ->orWhereHas(
                        'masterClient',
                        fn (Builder $client): Builder => $client
                            ->where('legal_name', 'like', $pattern)
                            ->orWhere('tax_id', 'like', $pattern),
                    ),
            ),
            'employees' => $query->where(
                fn (Builder $employees): Builder => $employees
                    ->where('username', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhere('first_names', 'like', $pattern)
                    ->orWhere('paternal_surname', 'like', $pattern)
                    ->orWhere('maternal_surname', 'like', $pattern),
            ),
            'areas' => $query->where(
                fn (Builder $areas): Builder => $areas
                    ->where('nombre', 'like', $pattern)
                    ->orWhere('descripcion', 'like', $pattern),
            ),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, value: string}>
     */
    private function filterSummary(array $filters): array
    {
        $summary = [];

        if ($filters['completeData']) {
            $summary[] = [
                'label' => 'Datos',
                'value' => 'Completos',
            ];
        }

        if (
            $filters['reportType'] === 'companies'
            && $filters['completeData']
            && $filters['companyIds'] !== []
        ) {
            $summary[] = [
                'label' => 'Empresas',
                'value' => Company::query()
                    ->whereIn('id', $filters['companyIds'])
                    ->newestRegistrations()
                    ->pluck('legal_name')
                    ->implode(', '),
            ];
        }

        if ($filters['status'] !== 'all') {
            $summary[] = [
                'label' => 'Estado',
                'value' => self::statusOptions($filters['reportType'])[$filters['status']],
            ];
        }

        if (filled($filters['companyId'])) {
            $summary[] = [
                'label' => 'Empresa',
                'value' => Company::query()->whereKey($filters['companyId'])->value('legal_name') ?? 'No disponible',
            ];
        }

        foreach (['dateFrom' => 'Desde', 'dateTo' => 'Hasta'] as $field => $label) {
            if (filled($filters[$field])) {
                $summary[] = [
                    'label' => $label,
                    'value' => Carbon::createFromFormat('Y-m-d\TH:i', $filters[$field])->format('d/m/Y H:i'),
                ];
            }
        }

        if (filled(trim($filters['search']))) {
            $summary[] = [
                'label' => 'Búsqueda',
                'value' => trim($filters['search']),
            ];
        }

        return $summary;
    }

    private function filename(string $reportType, string $extension): string
    {
        return "reporte-{$reportType}-".now()->format('Ymd-His').".{$extension}";
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function selectedCompanyName(array $filters): ?string
    {
        if (! filled($filters['companyId'])) {
            return null;
        }

        return Company::query()->whereKey($filters['companyId'])->value('legal_name');
    }
}

<?php

namespace App\Filament\Resources\AreaCompanyAssignments\Pages;

use App\Filament\Resources\AreaCompanyAssignments\AreaCompanyAssignmentResource;
use App\Models\Area;
use App\Models\Company;
use App\Models\User;
use App\Services\AdminNotificationService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignAreaCompanies extends Page
{
    protected static string $resource = AreaCompanyAssignmentResource::class;

    protected static ?string $title = 'Asignación empresas';

    protected static ?string $breadcrumb = 'Asignación empresas';

    protected string $view = 'filament.resources.area-company-assignments.pages.assign-area-companies';

    public ?string $areaId = null;

    public bool $assigned = false;

    public array $removeIds = [];

    public string $search = '';

    public function switchList(bool $assigned): void
    {
        $this->assigned = $assigned;
        $this->search = '';
        $this->companyPage = 1;
    }

    public function applyChanges(AdminNotificationService $adminNotifications): void
    {
        $this->ensureCanAssign();
        $this->validate(['removeIds' => ['array'], 'removeIds.*' => ['integer', 'distinct']]);
        DB::transaction(function () use ($adminNotifications): void {
            if ($this->removeIds) {
                $area = Area::query()->lockForUpdate()->findOrFail((int) $this->areaId);
                if ($area->companies()->whereIn('companies.id', $this->removeIds)->count() !== count($this->removeIds)) {
                    throw ValidationException::withMessages(['removeIds' => 'La asignación cambió. Actualiza la selección.']);
                }
                $area->companies()->detach($this->removeIds);
            }
            if ($this->selectedCompanyIds) {
                $this->confirmAssignment($adminNotifications);
            } else {
                Notification::make()->title('Asignaciones retiradas')->success()->send();
            }
        });

        if ($this->removeIds !== []) {
            $areaName = Area::query()->whereKey((int) $this->areaId)->value('nombre');
            $adminNotifications->notifyAdministrators(
                'Empresas retiradas de un área',
                'Se retiraron '.count($this->removeIds).' empresas del área '.$areaName.'.',
            );
        }

        $this->removeIds = [];
        $this->resetValidation();
    }

    /**
     * @var list<string>
     */
    public array $selectedCompanyIds = [];

    public int $companyPage = 1;

    public static function canAccess(array $parameters = []): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    public function getSubheading(): ?string
    {
        return 'Asigna empresas a un área para que sus usuarios puedan consultar los datos disponibles.';
    }

    public function mount(): void
    {
        $this->ensureCanAssign();

        $area = Area::query()->orderBy('nombre')->first();
        $this->areaId = $area instanceof Area ? (string) $area->getKey() : null;

        $requestedAreaId = request()->query('area');

        if (is_numeric($requestedAreaId)) {
            $requestedArea = Area::query()->whereKey((int) $requestedAreaId)->first();

            if ($requestedArea instanceof Area) {
                $this->areaId = (string) $requestedArea->getKey();
            }
        }
    }

    public function updatedAreaId(): void
    {
        $this->switchList(false);
        $this->removeIds = [];
        $this->selectedCompanyIds = [];
        $this->search = '';
        $this->companyPage = 1;
        $this->resetValidation();
    }

    public function updatedSearch(): void
    {
        $this->companyPage = 1;
    }

    public function previousCompanyPage(): void
    {
        $this->companyPage = max(1, $this->companyPage - 1);
    }

    public function nextCompanyPage(): void
    {
        $lastPage = max(1, (int) ceil($this->filteredCompaniesQuery()->count() / 50));
        $this->companyPage = min($lastPage, $this->companyPage + 1);
    }

    public function confirmAssignment(AdminNotificationService $adminNotifications): void
    {
        $this->ensureCanAssign();

        $data = $this->validate([
            'areaId' => ['required', 'integer'],
            'selectedCompanyIds' => ['required', 'array', 'min:1'],
            'selectedCompanyIds.*' => ['required', 'integer', 'distinct'],
        ], [
            'areaId.required' => 'Selecciona un área.',
            'areaId.integer' => 'Selecciona un área válida.',
            'selectedCompanyIds.required' => 'Selecciona al menos una empresa.',
            'selectedCompanyIds.array' => 'La selección de empresas no es válida.',
            'selectedCompanyIds.min' => 'Selecciona al menos una empresa.',
            'selectedCompanyIds.*.integer' => 'La selección contiene una empresa no válida.',
            'selectedCompanyIds.*.distinct' => 'La selección contiene empresas repetidas.',
        ]);

        $area = Area::query()->whereKey((int) $data['areaId'])->first();

        if (! $area instanceof Area) {
            throw ValidationException::withMessages(['areaId' => 'Selecciona un área disponible.']);
        }

        $companyIds = array_map('intval', $data['selectedCompanyIds']);

        $assignedCount = DB::transaction(function () use ($area, $companyIds): int {
            $companies = $this->availableCompaniesQuery($area)
                ->whereKey($companyIds)
                ->lockForUpdate()
                ->get();

            if ($companies->count() !== count($companyIds)) {
                throw ValidationException::withMessages([
                    'selectedCompanyIds' => 'Algunas empresas ya fueron asignadas o no están disponibles. Actualiza la selección.',
                ]);
            }

            $area->companies()->syncWithoutDetaching($companyIds);

            return $companies->count();
        });

        Notification::make()
            ->title('Asignación completada')
            ->body("Se asignaron {$assignedCount} empresas al área {$area->nombre}.")
            ->success()
            ->send();

        $adminNotifications->notifyAdministrators(
            'Empresas asignadas a un área',
            "Se asignaron {$assignedCount} empresas al área {$area->nombre}.",
        );

        $this->selectedCompanyIds = [];
        $this->search = '';
        $this->companyPage = 1;
        $this->resetValidation();
    }

    protected function getViewData(): array
    {
        $areas = Area::query()
            ->orderBy('nombre')
            ->get(['id', 'nombre']);
        $area = $areas->firstWhere('id', (int) $this->areaId);
        $assignedCompaniesCount = $area instanceof Area
            ? $area->companies()->count()
            : 0;
        $query = $area instanceof Area
            ? $this->filteredCompaniesQuery($area)
            : Company::query()->whereRaw('1 = 0');
        $matchingCompanyCount = $query->count();
        $lastCompanyPage = max(1, (int) ceil($matchingCompanyCount / 50));
        $this->companyPage = min(max(1, $this->companyPage), $lastCompanyPage);
        $companies = $query
            ->orderBy('legal_name')
            ->orderBy('id')
            ->forPage($this->companyPage, 50)
            ->get(['id', 'company_code', 'legal_name', 'tax_id', 'fiscal_address']);

        return compact(
            'areas',
            'area',
            'assignedCompaniesCount',
            'companies',
            'matchingCompanyCount',
            'lastCompanyPage',
        );
    }

    private function ensureCanAssign(): void
    {
        if (! static::canAccess()) {
            throw new AuthorizationException;
        }
    }

    /**
     * @return Builder<Company>
     */
    private function availableCompaniesQuery(Area $area): Builder
    {
        return Company::query()
            ->where('is_active', true)
            ->whereDoesntHave(
                'areas',
                fn (Builder $areas): Builder => $areas->whereKey($area->getKey()),
            );
    }

    /**
     * @return Builder<Company>
     */
    private function filteredCompaniesQuery(?Area $area = null): Builder
    {
        $area ??= Area::query()->whereKey((int) $this->areaId)->first();

        if (! $area instanceof Area) {
            return Company::query()->whereRaw('1 = 0');
        }

        $query = $this->assigned
            ? Company::whereHas('areas', fn (Builder $q) => $q->whereKey($area->id))
            : $this->availableCompaniesQuery($area);
        $search = trim($this->search);

        if ($search === '') {
            return $query;
        }

        $pattern = "%{$search}%";

        return $query->where(
            fn (Builder $companies): Builder => $companies
                ->where('legal_name', 'like', $pattern)
                ->orWhere('tax_id', 'like', $pattern)
                ->orWhere('company_code', 'like', $pattern),
        );
    }
}

<?php

namespace App\Filament\Resources\CompanyClients\Pages;

use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\MasterClient;
use App\Models\User;
use App\Models\WorkspaceRecord;
use App\Services\AdminNotificationService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignCompanyClients extends Page
{
    protected static string $resource = MasterClientResource::class;

    protected static ?string $title = 'Asignación clientes';

    protected static ?string $breadcrumb = 'Asignación clientes';

    protected string $view = 'filament.resources.company-clients.pages.assign-company-clients';

    public ?string $companyId = null;

    public bool $assigned = false;

    public array $removeIds = [];

    public string $search = '';

    public function switchList(bool $assigned): void
    {
        $this->assigned = $assigned;
        $this->search = '';
        $this->clientPage = 1;
    }

    public function applyChanges(AdminNotificationService $adminNotifications): void
    {
        $this->ensureCanAssign();
        $this->validate(['removeIds' => ['array'], 'removeIds.*' => ['integer', 'distinct']]);

        $removedCount = count($this->removeIds);
        $adminNotifications->withoutRecordNotifications(function () use ($adminNotifications): void {
            DB::transaction(function () use ($adminNotifications): void {
                if ($this->removeIds) {
                    $company = $this->manageableCompanies()->lockForUpdate()->findOrFail((int) $this->companyId);
                    $links = $company->clients()
                        ->whereIn(
                            'master_client_id',
                            $this->assignedClientsQuery($company)->whereKey($this->removeIds)->select('id'),
                        )
                        ->lockForUpdate()
                        ->get();

                    if ($links->count() !== count($this->removeIds)) {
                        throw ValidationException::withMessages([
                            'removeIds' => 'La asignación cambió. Actualiza la selección.',
                        ]);
                    }

                    foreach ($links as $link) {
                        if (! auth()->user()->can('delete', $link) || WorkspaceRecord::where('company_client_id', $link->id)->exists()) {
                            throw ValidationException::withMessages([
                                'removeIds' => 'No se pueden retirar clientes con operaciones vinculadas o sin permiso.',
                            ]);
                        }

                        $link->delete();
                    }
                }

                if ($this->selectedClientIds) {
                    $this->confirmAssignment($adminNotifications);
                } else {
                    Notification::make()->title('Asignaciones retiradas')->success()->send();
                }
            });
        });

        if ($removedCount > 0) {
            $companyName = $this->manageableCompanies()->whereKey((int) $this->companyId)->value('legal_name');
            $adminNotifications->notifyAdministrators(
                'Clientes retirados de una empresa',
                "Se retiraron {$removedCount} clientes de {$companyName}.",
            );
        }

        $this->removeIds = [];
        $this->resetValidation();
    }

    /**
     * @var list<string>
     */
    public array $selectedClientIds = [];

    public int $clientPage = 1;

    public static function canAccess(array $parameters = []): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->can('create', CompanyClient::class);
    }

    public function getSubheading(): ?string
    {
        return 'Vincula a una empresa los clientes registrados, sin duplicar asignaciones.';
    }

    public function mount(): void
    {
        $this->ensureCanAssign();

        $company = $this->manageableCompanies()->first();
        $this->companyId = $company instanceof Company ? (string) $company->getKey() : null;

        $requestedClientId = request()->query('cliente');

        if (! is_numeric($requestedClientId) || ! $company instanceof Company) {
            return;
        }

        $client = $this->availableClientsQuery($company)
            ->whereKey((int) $requestedClientId)
            ->first();

        if (! $client instanceof MasterClient) {
            return;
        }

        $this->selectedClientIds = [(string) $client->getKey()];
        $this->search = $client->legal_name;
    }

    public function updatedCompanyId(): void
    {
        $this->switchList(false);
        $this->removeIds = [];
        $this->selectedClientIds = [];
        $this->clientPage = 1;
        $this->resetValidation();
    }

    public function updatedSearch(): void
    {
        $this->clientPage = 1;
    }

    public function previousClientPage(): void
    {
        $this->clientPage = max(1, $this->clientPage - 1);
    }

    public function nextClientPage(): void
    {
        $lastPage = max(1, (int) ceil($this->filteredClientsQuery()->count() / 50));
        $this->clientPage = min($lastPage, $this->clientPage + 1);
    }

    public function confirmAssignment(AdminNotificationService $adminNotifications): void
    {
        $this->ensureCanAssign();

        $data = $this->validate([
            'companyId' => ['required', 'integer'],
            'selectedClientIds' => ['required', 'array', 'min:1'],
            'selectedClientIds.*' => ['required', 'integer', 'distinct'],
        ], [
            'companyId.required' => 'Selecciona una empresa.',
            'companyId.integer' => 'Selecciona una empresa válida.',
            'selectedClientIds.required' => 'Selecciona al menos un cliente.',
            'selectedClientIds.array' => 'La selección de clientes no es válida.',
            'selectedClientIds.min' => 'Selecciona al menos un cliente.',
            'selectedClientIds.*.integer' => 'La selección contiene un cliente no válido.',
            'selectedClientIds.*.distinct' => 'La selección contiene clientes repetidos.',
        ]);

        $company = $this->manageableCompanies()
            ->whereKey((int) $data['companyId'])
            ->first();

        if (! $company instanceof Company) {
            throw ValidationException::withMessages(['companyId' => 'Selecciona una empresa a la que tengas acceso.']);
        }

        $clientIds = array_map('intval', $data['selectedClientIds']);

        $assignedCount = $adminNotifications->withoutRecordNotifications(function () use ($company, $clientIds): int {
            return DB::transaction(function () use ($company, $clientIds): int {
                $clients = $this->availableClientsQuery($company)
                    ->whereKey($clientIds)
                    ->lockForUpdate()
                    ->get();

                if ($clients->count() !== count($clientIds)) {
                    throw ValidationException::withMessages([
                        'selectedClientIds' => 'Algunos clientes ya fueron asignados o no están disponibles para esta empresa. Actualiza la selección.',
                    ]);
                }

                foreach ($clients as $client) {
                    $company->clients()->create([
                        'master_client_id' => $client->getKey(),
                        'status' => CompanyClient::STATUS_ACTIVE,
                    ]);
                }

                return $clients->count();
            });
        });

        Notification::make()
            ->title('Asignación completada')
            ->body("Se asignaron {$assignedCount} clientes a {$company->legal_name}.")
            ->success()
            ->send();

        $adminNotifications->notifyAdministrators(
            'Clientes asignados a una empresa',
            "Se asignaron {$assignedCount} clientes a {$company->legal_name}.",
        );

        $this->selectedClientIds = [];
        $this->search = '';
        $this->clientPage = 1;
        $this->resetValidation();
    }

    protected function getViewData(): array
    {
        $companies = $this->manageableCompanies()
            ->orderBy('legal_name')
            ->get(['companies.id', 'companies.legal_name']);
        $company = $companies->firstWhere('id', (int) $this->companyId);
        $canViewAssignments = $company && Filament::auth()->user()->hasCompanyPermission($company, 'clients.view');
        $assignedClientsCount = $company instanceof Company
            ? $this->assignedClientsQuery($company)->count()
            : 0;
        $assignedClientsUrl = $company instanceof Company && $canViewAssignments
            ? CompanyClientResource::getUrl('index', ['empresa' => $company->getKey()])
            : null;
        $query = $company instanceof Company
            ? $this->filteredClientsQuery($company)
            : MasterClient::query()->whereRaw('1 = 0');
        $matchingClientCount = $query->count();
        $lastClientPage = max(1, (int) ceil($matchingClientCount / 50));
        $this->clientPage = min(max(1, $this->clientPage), $lastClientPage);
        $clients = $query
            ->orderBy('legal_name')
            ->orderBy('id')
            ->forPage($this->clientPage, 50)
            ->get(['id', 'legal_name', 'tax_id']);

        return compact(
            'assignedClientsCount',
            'assignedClientsUrl',
            'companies',
            'company',
            'clients',
            'matchingClientCount',
            'lastClientPage',
        );
    }

    /**
     * @return Builder<Company>
     */
    private function manageableCompanies(): Builder
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return Company::query()->whereRaw('1 = 0');
        }

        return $user->accessibleCompanies(['clients.manage']);
    }

    /**
     * @return Builder<MasterClient>
     */
    private function assignedClientsQuery(Company $company): Builder
    {
        $query = MasterClient::whereHas('companyClients', fn (Builder $q) => $q->where('company_id', $company->id));

        if (! auth()->user()->hasCompanyPermission($company, 'clients.view')) {
            $query->where('created_by', auth()->id());
        }

        return $query;
    }

    /** @return Builder<MasterClient> */
    private function availableClientsQuery(Company $company): Builder
    {
        $user = Filament::auth()->user();
        $query = MasterClient::query()
            ->whereDoesntHave(
                'companyClients',
                fn (Builder $associationQuery): Builder => $associationQuery->where('company_id', $company->getKey()),
            );

        if ($user instanceof User && ! $user->hasRole('super_admin')) {
            $query->where('created_by', $user->getKey());
        }

        return $query;
    }

    /**
     * @return Builder<MasterClient>
     */
    private function filteredClientsQuery(?Company $company = null): Builder
    {
        $company ??= $this->manageableCompanies()->whereKey((int) $this->companyId)->first();

        if (! $company instanceof Company) {
            return MasterClient::query()->whereRaw('1 = 0');
        }

        $query = $this->assigned
            ? $this->assignedClientsQuery($company)
            : $this->availableClientsQuery($company);

        return $query->when(filled($this->search), function (Builder $query): void {
            $search = trim($this->search);

            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery
                    ->where('legal_name', 'like', "%{$search}%")
                    ->orWhere('tax_id', 'like', "%{$search}%");
            });
        });
    }

    private function ensureCanAssign(): void
    {
        if (! static::canAccess()) {
            throw new AuthorizationException;
        }
    }
}

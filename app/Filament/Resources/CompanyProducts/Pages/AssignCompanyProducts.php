<?php

namespace App\Filament\Resources\CompanyProducts\Pages;

use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\User;
use App\Services\AdminNotificationService;
use App\Services\CompanyProductAssignmentService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Validation\Rule;

class AssignCompanyProducts extends Page
{
    protected static string $resource = CompanyProductResource::class;

    protected static ?string $title = 'Asignación de productos';

    protected static ?string $breadcrumb = 'Asignar productos';

    protected string $view = 'filament.resources.company-products.pages.assign-company-products';

    public ?string $companyId = null;

    public string $rubro = MasterProduct::DEFAULT_RUBRO;

    public string $quantity = '800';

    /**
     * @var list<int>
     */
    public array $previewProductIds = [];

    public int $previewPage = 1;

    public static function canAccess(array $parameters = []): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->can('create', CompanyProduct::class);
    }

    public function mount(): void
    {
        if (! static::canAccess()) {
            throw new AuthorizationException;
        }

        $company = $this->manageableCompanies()->first();
        $this->companyId = $company instanceof Company ? (string) $company->getKey() : null;
        $this->adjustQuantityToAvailability();
    }

    public function updatedCompanyId(mixed $value): void
    {
        $this->clearPreview();
        $this->adjustQuantityToAvailability();
    }

    public function updatedRubro(mixed $value): void
    {
        $this->clearPreview();
        $this->adjustQuantityToAvailability();
    }

    public function updatedQuantity(mixed $value): void
    {
        $this->clearPreview();
    }

    public function generateSelection(CompanyProductAssignmentService $assignmentService): void
    {
        $this->ensureCanAssign();
        $this->clearPreview();

        $data = $this->validate($this->selectionRules(), $this->validationMessages());
        $company = $this->manageableCompanies()->whereKey((int) $data['companyId'])->firstOrFail();
        $products = $assignmentService->generateSelection(
            $company,
            $data['rubro'],
            (int) $data['quantity'],
        );

        $this->previewProductIds = $products->modelKeys();
    }

    public function confirmAssignment(
        CompanyProductAssignmentService $assignmentService,
        AdminNotificationService $adminNotifications,
    ): void {
        $this->ensureCanAssign();

        $rules = $this->selectionRules();
        $rules['previewProductIds'] = ['required', 'array', 'min:1'];
        $rules['previewProductIds.*'] = ['required', 'integer', 'distinct'];

        $data = $this->validate($rules, $this->validationMessages());

        if (count($data['previewProductIds']) !== (int) $data['quantity']) {
            $this->addError('previewProductIds', 'La selección cambió. Genera otra selección antes de confirmar.');

            return;
        }

        $company = $this->manageableCompanies()->whereKey((int) $data['companyId'])->firstOrFail();
        $assignedCount = $adminNotifications->withoutRecordNotifications(
            fn (): int => $assignmentService->assign(
                $company,
                $data['rubro'],
                $data['previewProductIds'],
            ),
        );

        $this->clearPreview();
        $this->adjustQuantityToAvailability();

        Notification::make()
            ->title('Asignación completada')
            ->body("Se asignaron {$assignedCount} productos a {$company->legal_name}. El catálogo maestro no se modificó.")
            ->success()
            ->send();

        $adminNotifications->notifyAdministrators(
            'Productos asignados a una empresa',
            "Se asignaron {$assignedCount} productos a {$company->legal_name}.",
        );
    }

    public function previousPreviewPage(): void
    {
        $this->previewPage = max(1, $this->previewPage - 1);
    }

    public function nextPreviewPage(): void
    {
        $lastPage = max(1, (int) ceil(count($this->previewProductIds) / 50));
        $this->previewPage = min($lastPage, $this->previewPage + 1);
    }

    protected function getViewData(): array
    {
        $companies = $this->manageableCompanies()
            ->orderBy('legal_name')
            ->get(['companies.id', 'companies.legal_name']);
        $company = $companies->firstWhere('id', (int) $this->companyId);
        $assignmentService = app(CompanyProductAssignmentService::class);
        $canViewAssignments = Filament::auth()->user()?->can('viewAny', CompanyProduct::class) ?? false;
        $assignedProductsCount = $company instanceof Company
            ? $company->catalogProducts()->count()
            : 0;
        $assignedProductsUrl = $company instanceof Company && $canViewAssignments
            ? CompanyProductResource::getUrl('company-products', ['company' => $company->getKey()])
            : null;
        $availableCounts = $company instanceof Company
            ? $assignmentService->availableCountsByRubro($company)
            : [];
        $rubroOptions = [];

        foreach (MasterProduct::RUBROS as $rubroKey => $rubroLabel) {
            $availableCount = $availableCounts[$rubroKey] ?? 0;
            $rubroOptions[$rubroKey] = $rubroLabel.' · '.number_format($availableCount, 0, ',', '.').' disponibles';
        }

        $availableCount = $availableCounts[$this->rubro] ?? 0;
        $previewProducts = $company instanceof Company
            ? $assignmentService->previewProducts($company, $this->rubro, $this->previewProductIds)
            : new EloquentCollection;
        $previewTotal = count($this->previewProductIds);
        $lastPreviewPage = max(1, (int) ceil($previewProducts->count() / 50));
        $previewPage = min(max(1, $this->previewPage), $lastPreviewPage);
        $previewRows = $previewProducts->forPage($previewPage, 50)->values();
        $familyCount = $previewProducts
            ->map(static fn (MasterProduct $product): string => filled($product->family)
                ? mb_strtolower(trim((string) $product->family))
                : '__sin_familia__')
            ->unique()
            ->count();

        return compact(
            'assignedProductsCount',
            'assignedProductsUrl',
            'availableCount',
            'companies',
            'company',
            'familyCount',
            'previewPage',
            'previewProducts',
            'previewRows',
            'previewTotal',
            'rubroOptions',
            'lastPreviewPage',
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

        return $user->accessibleCompanies(['company_catalog.manage']);
    }

    private function ensureCanAssign(): void
    {
        if (! static::canAccess()) {
            throw new AuthorizationException;
        }
    }

    /**
     * @return array<string, array<int|string, mixed>>
     */
    private function selectionRules(): array
    {
        return [
            'companyId' => ['required', 'integer'],
            'rubro' => ['required', Rule::in(array_keys(MasterProduct::RUBROS))],
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'companyId.required' => 'Selecciona una empresa.',
            'companyId.integer' => 'Selecciona una empresa válida.',
            'rubro.required' => 'Selecciona un rubro.',
            'rubro.in' => 'Selecciona un rubro válido.',
            'quantity.required' => 'Indica cuántos productos necesitas.',
            'quantity.integer' => 'La cantidad debe ser un número entero.',
            'quantity.min' => 'La cantidad debe ser al menos 1.',
            'previewProductIds.required' => 'Genera una selección para poder asignarla.',
            'previewProductIds.array' => 'Genera una selección nueva antes de asignar.',
            'previewProductIds.min' => 'Genera una selección nueva antes de asignar.',
            'previewProductIds.*.integer' => 'La selección contiene un producto no válido.',
            'previewProductIds.*.distinct' => 'La selección contiene productos repetidos.',
        ];
    }

    private function clearPreview(): void
    {
        $this->previewProductIds = [];
        $this->previewPage = 1;
        $this->resetValidation();
    }

    private function adjustQuantityToAvailability(): void
    {
        if (! is_numeric($this->companyId)) {
            return;
        }

        $company = $this->manageableCompanies()->whereKey((int) $this->companyId)->first();

        if (! $company instanceof Company) {
            return;
        }

        $availableCount = app(CompanyProductAssignmentService::class)
            ->availableCountsByRubro($company)[$this->rubro] ?? 0;

        if ($availableCount === 0) {
            $this->quantity = '0';
        } elseif ((int) $this->quantity <= 0) {
            $this->quantity = (string) min(800, $availableCount);
        } elseif ((int) $this->quantity > $availableCount) {
            $this->quantity = (string) $availableCount;
        }
    }
}

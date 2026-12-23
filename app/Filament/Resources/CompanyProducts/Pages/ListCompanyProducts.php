<?php

namespace App\Filament\Resources\CompanyProducts\Pages;

use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Models\Company;
use App\Models\CompanyProduct;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;

class ListCompanyProducts extends ListRecords
{
    protected static string $resource = CompanyProductResource::class;

    #[Locked]
    public ?int $selectedCompanyId = null;

    public function mount(): void
    {
        parent::mount();

        if (request()->integer('empresa') > 0) {
            $this->selectedCompanyId = request()->integer('empresa');
        }
    }

    public function getSubheading(): ?string
    {
        return 'Consulta los productos asignados a las empresas, su precio unitario y estado de disponibilidad.';
    }

    protected function getHeaderActions(): array
    {
        if ($this->selectedCompanyId) {
            return [Action::make('backToCompanies')->label('Volver a empresas')->url(CompanyProductResource::getUrl('index'))];
        }

        return [
            Action::make('assignProducts')
                ->label('Asignar productos')
                ->url(CompanyProductResource::getUrl('assign'))
                ->visible(fn (): bool => auth()->user()?->can('create', CompanyProduct::class) ?? false),
        ];
    }

    public function getView(): string
    {
        return $this->selectedCompanyId
            ? 'filament.resources.company-products.pages.view-company-products'
            : 'filament.resources.company-products.pages.list-company-products';
    }

    public function getViewData(): array
    {
        if ($this->selectedCompanyId) {
            return ViewCompanyProducts::productsFor($this->selectedCompanyId);
        }

        $companyProductQuery = CompanyProductResource::getEloquentQuery();
        $companyIds = (clone $companyProductQuery)
            ->select('company_products.company_id')
            ->distinct()
            ->pluck('company_products.company_id');
        $assignedProductsCount = (clone $companyProductQuery)->count();
        $activeProductsCount = (clone $companyProductQuery)
            ->where('company_products.is_active', true)
            ->count();

        $companies = Company::query()
            ->whereIn('companies.id', $companyIds)
            ->withCount([
                'catalogProducts',
                'catalogProducts as active_catalog_products_count' => fn (Builder $query) => $query
                    ->where('company_products.is_active', true),
            ])
            ->orderBy('legal_name')
            ->paginate(12)
            ->withQueryString();

        return array_merge(parent::getViewData(), compact(
            'activeProductsCount',
            'assignedProductsCount',
            'companies',
        ));
    }
}

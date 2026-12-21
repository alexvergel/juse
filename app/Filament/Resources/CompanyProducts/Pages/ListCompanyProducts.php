<?php

namespace App\Filament\Resources\CompanyProducts\Pages;

use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Models\Company;
use App\Models\CompanyProduct;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCompanyProducts extends ListRecords
{
    protected static string $resource = CompanyProductResource::class;

    public function getSubheading(): ?string
    {
        return 'Consulta los productos asignados a las empresas, su precio unitario y estado de disponibilidad.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('assignProducts')
                ->label('Asignar productos')
                ->url(CompanyProductResource::getUrl('assign'))
                ->visible(fn (): bool => auth()->user()?->can('create', CompanyProduct::class) ?? false),
            CreateAction::make()
                ->label('Asignar un producto'),
        ];
    }

    public function getView(): string
    {
        return 'filament.resources.company-products.pages.list-company-products';
    }

    public function getViewData(): array
    {
        $companyIds = CompanyProductResource::getEloquentQuery()
            ->select('company_products.company_id')
            ->distinct()
            ->pluck('company_products.company_id');

        $companies = Company::query()
            ->whereIn('companies.id', $companyIds)
            ->with([
                'catalogProducts' => fn ($query) => $query
                    ->with('masterProduct')
                    ->orderBy('is_active', 'desc')
                    ->orderBy('master_product_id'),
            ])
            ->orderBy('legal_name')
            ->paginate(12)
            ->withQueryString();

        return array_merge(parent::getViewData(), compact('companies'));
    }
}

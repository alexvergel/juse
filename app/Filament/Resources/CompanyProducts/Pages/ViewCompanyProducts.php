<?php

namespace App\Filament\Resources\CompanyProducts\Pages;

use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;

class ViewCompanyProducts extends Page
{
    protected static string $resource = CompanyProductResource::class;

    protected static ?string $title = 'Productos asignados';

    protected static ?string $breadcrumb = 'Ver productos';

    protected string $view = 'filament.resources.company-products.pages.view-company-products';

    public int $companyId;

    public static function canAccess(array $parameters = []): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->can('viewAny', CompanyProduct::class);
    }

    public function mount(string $company): void
    {
        if (! static::canAccess()) {
            throw new AuthorizationException;
        }

        $this->companyId = (int) $company;
        self::resolveCompany($this->companyId);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToCompanies')
                ->label('Volver a empresas')
                ->url(CompanyProductResource::getUrl('index')),
        ];
    }

    protected function getViewData(): array
    {
        return self::productsFor($this->companyId);
    }

    public static function productsFor(int $companyId): array
    {
        $company = self::resolveCompany($companyId);
        $products = CompanyProductResource::getEloquentQuery()
            ->where('company_products.company_id', $company->getKey())
            ->orderBy('company_products.master_product_id')
            ->orderBy('company_products.id')
            ->paginate(25)
            ->withQueryString();
        $activeProductsCount = $company->catalogProducts()
            ->where('is_active', true)
            ->count();

        return compact('activeProductsCount', 'company', 'products');
    }

    private static function resolveCompany(int $companyId): Company
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $company = Company::query()->findOrFail($companyId);

        abort_unless($user->hasCompanyPermission($company, 'company_catalog.view'), 404);

        return $company;
    }
}

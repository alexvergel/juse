<?php

namespace App\Filament\Pages;

use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\Company;
use App\Models\MasterProduct;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Valuation;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Cotización';

    protected static ?string $navigationLabel = 'Inicio';

    protected string $view = 'filament.pages.dashboard';

    public function getColumns(): int|array
    {
        return 12;
    }

    protected function getViewData(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $companies = Company::query()
            ->where('is_active', true)
            ->when(
                ! $user->hasRole('super_admin'),
                fn (Builder $query) => $query->whereIn(
                    'companies.id',
                    $user->companyMemberships()
                        ->where('is_active', true)
                        ->whereHas('company', fn (Builder $companyQuery) => $companyQuery->where('is_active', true))
                        ->select('company_id'),
                ),
            )
            ->orderBy('legal_name')
            ->get(['id', 'legal_name']);

        $requestedCompanyId = request()->integer('empresa');
        $selectedCompany = $requestedCompanyId > 0
            ? $companies->firstWhere('id', $requestedCompanyId)
            : $companies->first();

        $canViewClients = $selectedCompany instanceof Company
            && $user->hasCompanyPermission($selectedCompany, 'clients.view');
        $canViewProducts = $selectedCompany instanceof Company
            && $user->hasCompanyPermission($selectedCompany, 'company_catalog.view');
        $canViewValuations = $selectedCompany instanceof Company
            && $user->hasCompanyPermission($selectedCompany, 'valuations.view');
        $canCreateValuations = $selectedCompany instanceof Company
            && $user->hasCompanyPermission($selectedCompany, 'valuations.create');

        $sections = [];
        $companyParameters = $selectedCompany instanceof Company
            ? ['empresa' => $selectedCompany->getKey()]
            : [];

        if ($canViewClients) {
            $sections[] = [
                'label' => 'Clientes',
                'url' => CompanyClientResource::getUrl('index', $companyParameters),
            ];
        }

        if ($canViewProducts) {
            $sections[] = [
                'label' => 'Productos',
                'url' => CompanyProductResource::getUrl('index', $companyParameters),
            ];
        }

        if ($canViewValuations) {
            $sections[] = [
                'label' => 'Valorizar',
                'url' => ValuationResource::getUrl('index', $companyParameters),
            ];
            $sections[] = [
                'label' => 'Cotizaciones',
                'url' => QuotationResource::getUrl('index', $companyParameters),
            ];
            $sections[] = [
                'label' => 'Reportes',
                'url' => CommercialReports::getUrl($companyParameters),
            ];
        }

        $recentClients = collect();
        $recentProducts = collect();
        $recentValuations = collect();
        $recentQuotations = collect();
        $clientCount = null;
        $productCount = null;
        $valuationCount = null;
        $quotationCount = null;

        if ($selectedCompany instanceof Company) {
            if ($canViewClients) {
                $clientCount = $selectedCompany->clients()->count();
                $recentClients = $selectedCompany->clients()
                    ->with('masterClient')
                    ->latest()
                    ->limit(4)
                    ->get();
            }

            if ($canViewProducts) {
                $productQuery = $selectedCompany->catalogProducts()
                    ->where('company_products.is_active', true);

                $productCount = (clone $productQuery)->count();
                $recentProducts = $productQuery
                    ->with([
                        'masterProduct' => fn (Builder $query) => $query->withCount('spareParts'),
                    ])
                    ->latest()
                    ->limit(4)
                    ->get();
            }

            if ($canViewValuations) {
                $valuationQuery = Valuation::query()
                    ->visibleTo($user)
                    ->where('valuations.company_id', $selectedCompany->getKey());
                $quotationQuery = Quotation::query()
                    ->visibleTo($user)
                    ->where('quotations.company_id', $selectedCompany->getKey());

                $valuationCount = (clone $valuationQuery)->count();
                $quotationCount = (clone $quotationQuery)->count();
                $recentValuations = $valuationQuery
                    ->latest('valued_at')
                    ->limit(4)
                    ->get();
                $recentQuotations = $quotationQuery
                    ->with('valuation')
                    ->latest('issued_at')
                    ->limit(4)
                    ->get();
            }
        }

        return [
            'companies' => $companies,
            'selectedCompany' => $selectedCompany,
            'showUnavailableCompany' => $requestedCompanyId > 0 && ! ($selectedCompany instanceof Company),
            'sections' => $sections,
            'canViewClients' => $canViewClients,
            'canViewProducts' => $canViewProducts,
            'canViewValuations' => $canViewValuations,
            'canCreateValuations' => $canCreateValuations,
            'canViewMasterProducts' => $user->can('viewAny', MasterProduct::class),
            'masterProductsUrl' => MasterProductResource::getUrl('index'),
            'createValuationUrl' => $canCreateValuations
                ? ValuationResource::getUrl('create', $companyParameters)
                : null,
            'clientCount' => $clientCount,
            'productCount' => $productCount,
            'valuationCount' => $valuationCount,
            'quotationCount' => $quotationCount,
            'recentClients' => $recentClients,
            'recentProducts' => $recentProducts,
            'recentValuations' => $recentValuations,
            'recentQuotations' => $recentQuotations,
        ];
    }
}

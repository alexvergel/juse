<?php

namespace App\Filament\Pages;

use App\Filament\Resources\CompanyClients\CompanyClientReadOnlyResource;
use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\Company;
use App\Models\MasterProduct;
use App\Models\ProductUnlockRequest;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Valuation;
use App\Models\ValuationDraft;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

class Dashboard extends Page
{
    protected static ?string $slug = 'resumen';

    protected static ?string $title = 'Resumen comercial';

    protected static ?string $navigationLabel = 'Resumen';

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

        $companies = $user->accessibleCompanies([
            'companies.view',
            'clients.view',
            'company_catalog.view',
            'valuations.view',
            'valuations.create',
        ])
            ->newestRegistrations()
            ->get(['id', 'legal_name', 'is_active']);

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
                'url' => CompanyClientReadOnlyResource::getUrl('index', $companyParameters),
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
                'label' => 'Valorizaciones',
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
        $myDrafts = collect();
        $clientCount = null;
        $productCount = null;
        $valuationCount = null;
        $quotationCount = null;
        $monthlyValuedPen = 0.0;
        $monthlyQuotedPen = 0.0;
        $monthlyApprovedPen = 0.0;
        $pendingUncotizedCount = 0;
        $expiringSoonCount = 0;
        $draftCount = 0;
        $pendingUnlockRequestsCount = 0;

        if ($selectedCompany instanceof Company) {
            if ($canViewClients) {
                $clientCount = $selectedCompany->clients()->count();
                $recentClients = $selectedCompany->clients()
                    ->with('masterClient')
                    ->newestRegistrations()
                    ->limit(4)
                    ->get();
            }

            if ($canViewProducts) {
                $productQuery = $selectedCompany->catalogProducts()
                    ->where('company_products.is_active', true);

                $productCount = (clone $productQuery)->count();
                $recentProducts = $productQuery
                    ->with([
                        'masterProduct' => fn ($query) => $query->withCount('spareParts'),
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

                $monthStart = now()->startOfMonth();
                $monthEnd = now()->endOfMonth();

                $valuationCount = (clone $valuationQuery)->count();
                $quotationCount = (clone $quotationQuery)->count();
                $monthlyValuedPen = (float) (clone $valuationQuery)
                    ->whereBetween('valued_at', [$monthStart, $monthEnd])
                    ->sum('total_pen');
                $monthlyQuotedPen = (float) (clone $quotationQuery)
                    ->join('valuations', 'valuations.id', '=', 'quotations.valuation_id')
                    ->whereBetween('quotations.issued_at', [$monthStart, $monthEnd])
                    ->whereNotIn('quotations.status', ['rejected', 'replaced'])
                    ->sum('valuations.total_pen');
                $monthlyApprovedPen = (float) (clone $quotationQuery)
                    ->join('valuations', 'valuations.id', '=', 'quotations.valuation_id')
                    ->whereBetween('quotations.issued_at', [$monthStart, $monthEnd])
                    ->where('quotations.status', 'approved')
                    ->sum('valuations.total_pen');

                $pendingUncotizedCount = (clone $valuationQuery)
                    ->whereDoesntHave('quotations')
                    ->count();
                $expiringSoonCount = (clone $quotationQuery)
                    ->whereIn('quotations.status', Quotation::OPEN)
                    ->whereBetween('quotations.expires_on', [today()->toDateString(), today()->addDays(3)->toDateString()])
                    ->count();

                $draftQuery = ValuationDraft::ownedBy($user)
                    ->where('company_id', $selectedCompany->getKey());
                $draftCount = (clone $draftQuery)->count();
                $pendingUnlockRequestsCount = ProductUnlockRequest::query()
                    ->visibleTo($user)
                    ->where('company_id', $selectedCompany->getKey())
                    ->pending()
                    ->count();
                $myDrafts = (clone $draftQuery)
                    ->latest('updated_at')
                    ->limit(4)
                    ->get();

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
            'masterProductsUrl' => MasterProductResource::getUrl('index', panel: 'administracion'),
            'createValuationUrl' => $canCreateValuations
                ? ValuationResource::getUrl('create', $companyParameters)
                : null,
            'clientCount' => $clientCount,
            'productCount' => $productCount,
            'valuationCount' => $valuationCount,
            'quotationCount' => $quotationCount,
            'monthlyValuedPen' => $monthlyValuedPen,
            'monthlyQuotedPen' => $monthlyQuotedPen,
            'monthlyApprovedPen' => $monthlyApprovedPen,
            'pendingUncotizedCount' => $pendingUncotizedCount,
            'expiringSoonCount' => $expiringSoonCount,
            'draftCount' => $draftCount,
            'pendingUnlockRequestsCount' => $pendingUnlockRequestsCount,
            'myDrafts' => $myDrafts,
            'recentClients' => $recentClients,
            'recentProducts' => $recentProducts,
            'recentValuations' => $recentValuations,
            'recentQuotations' => $recentQuotations,
            'userFirstName' => explode(' ', trim((string) $user->first_names))[0] ?: $user->name,
        ];
    }
}

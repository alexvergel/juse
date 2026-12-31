<?php

namespace App\Filament\Pages;

use App\Filament\Resources\MasterProducts\MasterProductResource;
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

        $companyParameters = $selectedCompany instanceof Company
            ? ['empresa' => $selectedCompany->getKey()]
            : [];

        $recentValuations = collect();
        $recentQuotations = collect();
        $myDrafts = collect();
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
                $totals = (clone $quotationQuery)
                    ->join('valuations', 'valuations.id', '=', 'quotations.valuation_id')
                    ->whereBetween('quotations.issued_at', [$monthStart, $monthEnd])
                    ->whereNotIn('quotations.status', ['rejected', 'replaced'])
                    ->toBase()
                    ->selectRaw('SUM(valuations.total_pen) AS quoted, SUM(CASE WHEN quotations.status = ? THEN valuations.total_pen ELSE 0 END) AS approved', ['approved'])
                    ->first();
                $monthlyQuotedPen = (float) $totals->quoted;
                $monthlyApprovedPen = (float) $totals->approved;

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
                    ->get(['id', 'revision', 'updated_at']);

                $recentValuations = $valuationQuery
                    ->latest('valued_at')
                    ->limit(4)
                    ->get(['id', 'client_name', 'total_pen', 'valued_at']);
                $recentQuotations = $quotationQuery
                    ->with('valuation:id,client_name')
                    ->latest('issued_at')
                    ->limit(4)
                    ->get(['id', 'valuation_id', 'currency', 'issued_at', 'quotation_number']);
            }
        }

        return [
            'companies' => $companies,
            'selectedCompany' => $selectedCompany,
            'showUnavailableCompany' => $requestedCompanyId > 0 && ! ($selectedCompany instanceof Company),
            'canViewClients' => $canViewClients,
            'canViewProducts' => $canViewProducts,
            'canViewValuations' => $canViewValuations,
            'canCreateValuations' => $canCreateValuations,
            'canViewMasterProducts' => $user->can('viewAny', MasterProduct::class),
            'masterProductsUrl' => MasterProductResource::getUrl('index', panel: 'administracion'),
            'createValuationUrl' => $canCreateValuations
                ? ValuationResource::getUrl('create', $companyParameters)
                : null,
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
            'recentValuations' => $recentValuations,
            'recentQuotations' => $recentQuotations,
            'userFirstName' => explode(' ', trim((string) $user->first_names))[0] ?: $user->name,
        ];
    }
}

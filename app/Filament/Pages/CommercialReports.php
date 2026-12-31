<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\ProductUnlock;
use App\Models\ProductUnlockRequest;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Valuation;
use App\Models\ValuationItem;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

class CommercialReports extends Page
{
    protected static ?string $slug = 'reportes';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $navigationLabel = 'Reportes';

    protected static string|\UnitEnum|null $navigationGroup = 'Cotización';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Reportes comerciales';

    protected string $view = 'filament.pages.commercial-reports';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->can('viewAny', Valuation::class);
    }

    protected function getViewData(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $activeTab = match (request()->query('tab')) {
            'desbloqueos' => 'desbloqueos',
            'actividad' => 'actividad',
            default => 'resumen',
        };
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();
        $companyId = request()->integer('empresa');
        $employeeId = request()->integer('empleado');
        $clientSearch = trim((string) request()->query('cliente', ''));
        $productSearch = trim((string) request()->query('producto', ''));
        $fromDate = trim((string) request()->query('desde', ''));
        $untilDate = trim((string) request()->query('hasta', ''));

        $companyParameters = $companyId > 0 ? ['empresa' => $companyId] : [];
        $valuations = Valuation::query()->visibleTo($user);
        $quotations = Quotation::query()->visibleTo($user);
        $unlocksBase = ProductUnlock::query()->visibleTo($user);

        if ($companyId > 0) {
            $valuations->where('valuations.company_id', $companyId);
            $quotations->where('quotations.company_id', $companyId);
            $unlocksBase->where('product_unlocks.company_id', $companyId);
        }

        $common = [
            'activeTab' => $activeTab,
            'companyParameters' => $companyParameters,
            'totalUnlocksCount' => (clone $unlocksBase)->count(),
        ];

        if ($activeTab === 'desbloqueos') {
            $unlocksQuery = (clone $unlocksBase)
                ->with([
                    'user',
                    'company',
                    'companyClient.masterClient',
                    'companyProduct.masterProduct',
                    'valuation',
                    'previousValuation',
                ])
                ->when($employeeId > 0, fn (Builder $query): Builder => $query->where('product_unlocks.user_id', $employeeId))
                ->when($clientSearch !== '', fn (Builder $query): Builder => $query->whereHas('companyClient.masterClient', function (Builder $clientQuery) use ($clientSearch): void {
                    $clientQuery->where('legal_name', 'like', "%{$clientSearch}%")
                        ->orWhere('tax_id', 'like', "%{$clientSearch}%");
                }))
                ->when($productSearch !== '', fn (Builder $query): Builder => $query->whereHas('companyProduct', function (Builder $productQuery) use ($productSearch): void {
                    $productQuery->where('company_code', 'like', "%{$productSearch}%")
                        ->orWhereHas('masterProduct', function (Builder $masterQuery) use ($productSearch): void {
                            $masterQuery->where('code', 'like', "%{$productSearch}%")
                                ->orWhere('description', 'like', "%{$productSearch}%");
                        });
                }))
                ->when($fromDate !== '', fn (Builder $query): Builder => $query->whereDate('product_unlocks.unlocked_at', '>=', $fromDate))
                ->when($untilDate !== '', fn (Builder $query): Builder => $query->whereDate('product_unlocks.unlocked_at', '<=', $untilDate))
                ->latest('unlocked_at');

            $accessibleCompanies = $user->accessibleCompanies(['valuations.view'])
                ->newestRegistrations()
                ->get(['id', 'legal_name']);

            $unlockEmployees = User::query()
                ->whereIn('id', ProductUnlock::query()->visibleTo($user)->select('user_id'))
                ->orderBy('first_names')
                ->get(['id', 'first_names', 'paternal_surname', 'maternal_surname']);

            return $common + [
                'pendingUnlockRequests' => ProductUnlockRequest::query()
                    ->visibleTo($user)
                    ->pending()
                    ->with(['requester', 'company', 'companyClient.masterClient', 'companyProduct.masterProduct'])
                    ->latest('id')
                    ->limit(25)
                    ->get(),
                'canAuthorizeUnlocks' => $user->hasRole('super_admin') || $user->supervisedCommercialAreaIds() !== [],
                'unlocks' => $unlocksQuery->limit(50)->get(),
                'accessibleCompanies' => $accessibleCompanies,
                'unlockEmployees' => $unlockEmployees,
                'filters' => [
                    'empresa' => $companyId > 0 ? $companyId : '',
                    'empleado' => $employeeId > 0 ? $employeeId : '',
                    'cliente' => $clientSearch,
                    'producto' => $productSearch,
                    'desde' => $fromDate,
                    'hasta' => $untilDate,
                ],
            ];
        }

        if ($activeTab === 'actividad') {
            $counts = $quotations->toBase()
                ->selectRaw('status, CASE WHEN expires_on < ? THEN 1 ELSE 0 END AS overdue, COUNT(*) AS quantity', [today()->toDateString()])
                ->groupBy('status', 'overdue')
                ->get();

            $statusBreakdown = [];
            foreach (Quotation::STATES as $key => $label) {
                $statusBreakdown[$key] = ['label' => $label, 'count' => 0];
            }
            foreach ($counts as $row) {
                $status = $row->overdue && in_array($row->status, Quotation::OPEN, true) ? 'expired' : $row->status;
                if ($row->status !== 'expired' && isset($statusBreakdown[$status])) {
                    $statusBreakdown[$status]['count'] += (int) $row->quantity;
                }
            }

            $topClients = (clone $valuations)
                ->selectRaw('client_name, COUNT(*) as valuations_count, SUM(total_pen) as total_pen')
                ->groupBy('client_name')
                ->orderByDesc('total_pen')
                ->limit(8)
                ->get();

            $topProducts = ValuationItem::query()
                ->join('valuations', 'valuations.id', '=', 'valuation_items.valuation_id')
                ->whereIn('valuations.id', (clone $valuations)->select('valuations.id'))
                ->selectRaw('valuation_items.product_code, valuation_items.product_description, SUM(valuation_items.quantity) as total_quantity, SUM(valuation_items.line_total_pen) as total_pen')
                ->groupBy('valuation_items.product_code', 'valuation_items.product_description')
                ->orderByDesc('total_pen')
                ->limit(8)
                ->get();

            return $common + [
                'statusBreakdown' => $statusBreakdown,
                'topClients' => $topClients,
                'topProducts' => $topProducts,
            ];
        }

        $monthlyValuations = (clone $valuations)
            ->whereBetween('valued_at', [$startOfMonth, $endOfMonth])
            ->toBase()->selectRaw('COUNT(*) AS quantity, COALESCE(SUM(total_pen), 0) AS total_pen')->first();
        $monthlyQuotations = (clone $quotations)
            ->whereBetween('issued_at', [$startOfMonth, $endOfMonth]);
        $monthlyUnlocksCount = (clone $unlocksBase)
            ->whereBetween('unlocked_at', [$startOfMonth, $endOfMonth])
            ->count();

        return $common + [
            'valuationCount' => (int) $monthlyValuations->quantity,
            'valuationTotalPen' => $monthlyValuations->total_pen,
            'quotationCount' => (clone $monthlyQuotations)->count(),
            'monthlyUnlocksCount' => $monthlyUnlocksCount,
            'recentValuations' => (clone $valuations)
                ->with(['company', 'creator'])
                ->latest('valued_at')
                ->limit(6)
                ->get(),
            'recentQuotations' => (clone $quotations)
                ->with(['company', 'valuation', 'creator'])
                ->latest('issued_at')
                ->limit(6)
                ->get(),
            'valuationListUrl' => ValuationResource::getUrl('index', $companyParameters),
            'quotationListUrl' => QuotationResource::getUrl('index', $companyParameters),
        ];
    }
}

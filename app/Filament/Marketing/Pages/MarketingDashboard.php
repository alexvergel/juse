<?php

namespace App\Filament\Marketing\Pages;

use App\Models\Company;
use App\Models\MarketingAssetLink;
use App\Models\MasterClient;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class MarketingDashboard extends Page
{
    protected static ?string $title = 'Marketing';

    protected static ?string $navigationLabel = 'Resumen';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.marketing.pages.marketing-overview';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();
        $panel = Filament::getPanel('marketing', isStrict: false);

        return $user instanceof User
            && $panel !== null
            && $user->canAccessPanel($panel);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $companies = $user->workspaceCompanies('marketing');
        $clients = MasterClient::query();
        if (! $user->hasRole('super_admin')) {
            $clients->whereHas('companyClients', fn (Builder $q) => $q->whereIn('company_id', (clone $companies)->select('companies.id')));
        }

        $groups = [
            Company::class => $this->summary($companies, MarketingAssetLink::COMPANY_FIELDS, MarketingCompaniesPage::class, 'Empresas', 'heroicon-o-building-office-2'),
            MasterClient::class => $this->summary($clients, MarketingAssetLink::CLIENT_FIELDS, MarketingClientsPage::class, 'Clientes', 'heroicon-o-user-group'),
        ];

        $recentUpdates = MarketingAssetLink::query()
            ->with(['linkable', 'updatedBy'])
            ->where(function (Builder $query) use ($companies, $clients): void {
                foreach ([Company::class => $companies, MasterClient::class => $clients] as $type => $records) {
                    $query->orWhere(function (Builder $q) use ($type, $records): void {
                        $q->where('linkable_type', $type)
                            ->withResources($type === Company::class ? MarketingAssetLink::COMPANY_FIELDS : MarketingAssetLink::CLIENT_FIELDS)
                            ->whereIn('linkable_id', (clone $records)->select('id'));
                    });
                }
            })
            ->latest('updated_at')->latest('id')
            ->limit(6)
            ->get();

        return [
            'groups' => $groups,
            'resourceCount' => array_sum(array_column($groups, 'resources')),
            'pendingCount' => array_sum(array_column($groups, 'pending')),
            'recentUpdates' => $recentUpdates,
        ];
    }

    private function summary(Builder $records, array $fields, string $page, string $label, string $icon): array
    {
        $total = (clone $records)->count();
        // Solo se interpolan columnas del catálogo interno de recursos.
        $sum = implode(' + ', array_map(fn ($field) => "CASE WHEN TRIM({$field}) <> '' THEN 1 ELSE 0 END", array_keys($fields)));
        $stats = MarketingAssetLink::query()
            ->where('linkable_type', $records->getModel()->getMorphClass())
            ->whereIn('linkable_id', (clone $records)->select('id'))
            ->withResources($fields)
            ->selectRaw("COUNT(*) AS covered, SUM({$sum}) AS resources")
            ->toBase()->first();

        $covered = (int) $stats->covered;
        $pending = max(0, $total - $covered);
        $preview = $pending ? (clone $records)
            ->whereDoesntHave('marketingAssetLinks', fn (Builder $q) => $q->withResources($fields))
            ->orderBy('legal_name')->orderBy('id')->limit(3)->get(['id', 'legal_name', 'tax_id']) : collect();

        return [
            'label' => $label,
            'icon' => $icon,
            'page' => $page,
            'fields' => $fields + ['notes' => 'Observaciones'],
            'total' => $total,
            'covered' => $covered,
            'percent' => $total ? (int) round(100 * $covered / $total) : 0,
            'resources' => (int) $stats->resources,
            'pending' => $pending,
            'preview' => $preview,
            'withUrl' => $page::getUrl(['estado' => 'con']),
            'withoutUrl' => $page::getUrl(['estado' => 'sin']),
        ];
    }
}

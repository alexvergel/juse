<?php

namespace App\Filament\Marketing\Pages;

use App\Filament\Marketing\Pages\Concerns\InteractsWithMarketingLinks;
use App\Models\MarketingAssetLink;
use App\Models\MasterClient;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class MarketingClientsPage extends Page
{
    use InteractsWithMarketingLinks;

    protected const TARGET = 'client';

    protected static ?string $slug = 'clientes';

    protected static ?string $title = 'Clientes';

    protected static ?string $navigationLabel = 'Clientes';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.marketing.pages.marketing-dashboard';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $search = trim($this->search);
        $clientsQuery = MasterClient::query();

        if (! $user->hasRole('super_admin')) {
            $accessibleCompanyIds = $user->workspaceCompanies('marketing')->select('companies.id');
            $clientsQuery->whereHas('companyClients', fn (Builder $query) => $query->whereIn('company_id', $accessibleCompanyIds));
        }

        if ($search !== '') {
            $clientsQuery->where(function (Builder $query) use ($search): void {
                $query->where('legal_name', 'like', "%{$search}%")
                    ->orWhere('tax_id', 'like', "%{$search}%");
            });
        }

        return [
            'mode' => 'clientes',
            ...$this->listing($clientsQuery),
            'fields' => MarketingAssetLink::CLIENT_FIELDS,
            'targetType' => self::TARGET,
        ];
    }
}

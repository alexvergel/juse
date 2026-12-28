<?php

namespace App\Filament\Marketing\Pages;

use App\Filament\Marketing\Pages\Concerns\InteractsWithMarketingLinks;
use App\Models\MarketingAssetLink;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class MarketingCompaniesPage extends Page
{
    use InteractsWithMarketingLinks;

    protected const TARGET = 'company';

    protected static ?string $slug = 'empresas';

    protected static ?string $title = 'Empresas';

    protected static ?string $navigationLabel = 'Empresas';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 2;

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
        $companiesQuery = $user->workspaceCompanies('marketing');

        if ($search !== '') {
            $companiesQuery->where(function (Builder $query) use ($search): void {
                $query->where('legal_name', 'like', "%{$search}%")
                    ->orWhere('tax_id', 'like', "%{$search}%")
                    ->orWhere('company_code', 'like', "%{$search}%");
            });
        }

        return [
            'mode' => 'empresas',
            ...$this->listing($companiesQuery),
            'fields' => MarketingAssetLink::COMPANY_FIELDS,
            'targetType' => self::TARGET,
        ];
    }
}

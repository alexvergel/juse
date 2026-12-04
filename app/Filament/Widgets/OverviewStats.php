<?php

namespace App\Filament\Widgets;

use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyMembership;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Valuation;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class OverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $stats = [];

        if ($user->hasRole('super_admin') || $user->hasAnyCompanyPermission('companies.view')) {
            $companies = Company::query()->where('is_active', true);
            self::scopeByCompanyPermission($companies, $user, 'companies.view', 'companies.id');

            $stats[] = Stat::make('Empresas activas', number_format($companies->count()))
                ->description('Empresas atendidas disponibles')
                ->color('primary');
        }

        if ($user->hasAnyCompanyPermission('valuations.view')) {
            $valuations = Valuation::query()
                ->visibleTo($user)
                ->whereBetween('valued_at', [now()->startOfMonth(), now()->endOfMonth()]);
            $quotations = Quotation::query()
                ->visibleTo($user)
                ->whereBetween('issued_at', [now()->startOfMonth(), now()->endOfMonth()]);

            $stats[] = Stat::make('Valorizaciones del mes', number_format($valuations->count()))
                ->description('Registros guardados este mes')
                ->color('success');
            $stats[] = Stat::make('Cotizaciones del mes', number_format($quotations->count()))
                ->description('Documentos comerciales emitidos este mes')
                ->color('info');
        }

        if ($user->hasAnyCompanyPermission('clients.view')) {
            $clients = CompanyClient::query();
            self::scopeByCompanyPermission($clients, $user, 'clients.view', 'company_clients.company_id');

            $stats[] = Stat::make('Destinatarios', number_format($clients->count()))
                ->description('Registros accesibles')
                ->color('warning');
        }

        if ($user->hasAnyCompanyPermission('company_catalog.view')) {
            $products = CompanyProduct::query()->where('is_active', true);
            self::scopeByCompanyPermission($products, $user, 'company_catalog.view', 'company_products.company_id');

            $stats[] = Stat::make('Productos habilitados', number_format($products->count()))
                ->description('En los catálogos de empresa')
                ->color('info');
        } elseif ($user->can('viewAny', MasterProduct::class)) {
            $stats[] = Stat::make(
                'Catálogo maestro',
                number_format(MasterProduct::query()->where('is_active', true)->count()),
            )
                ->description('Productos y repuestos activos')
                ->color('info');
        }

        return $stats;
    }

    private static function scopeByCompanyPermission(
        Builder $query,
        User $user,
        string $permission,
        string $companyColumn,
    ): void {
        if ($user->hasRole('super_admin')) {
            return;
        }

        $query->whereIn(
            $companyColumn,
            CompanyMembership::query()
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->whereHas('company', fn (Builder $companyQuery) => $companyQuery->where('is_active', true))
                ->whereHas('role.permissions', fn (Builder $roleQuery) => $roleQuery->where('name', $permission))
                ->select('company_id'),
        );
    }
}

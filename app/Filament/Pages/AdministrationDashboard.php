<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use App\Models\Valuation;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Auth\Access\AuthorizationException;

class AdministrationDashboard extends BaseDashboard
{
    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected string $view = 'filament.pages.administration-dashboard';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && $user->canAccessPanel(Filament::getPanel('administracion'));
    }

    protected function getViewData(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $metricGroups = [];
        $addMetric = static function (string $group, string $label, int $value, string $detail) use (&$metricGroups): void {
            $metricGroups[$group][] = [
                'label' => $label,
                'value' => $value,
                'detail' => $detail,
            ];
        };

        if (CompanyResource::canAccess()) {
            $addMetric('Organización y accesos', 'Empresas', Company::query()->count(), 'Registradas en JUNOVA');
        }

        if (AreaResource::canAccess()) {
            $addMetric('Organización y accesos', 'Áreas', Area::query()->count(), 'Áreas configuradas');
        }

        if (RoleResource::canAccess()) {
            $addMetric('Organización y accesos', 'Roles', Role::query()->count(), 'Roles disponibles');
        }

        if (UserResource::canAccess()) {
            $addMetric(
                'Organización y accesos',
                'Administradores',
                UserResource::getEloquentQuery()->count(),
                'Cuentas de administración',
            );
        }

        if (EmployeeResource::canAccess()) {
            $employees = EmployeeResource::getEloquentQuery();
            $addMetric('Organización y accesos', 'Empleados', (clone $employees)->count(), 'Cuentas del equipo');
            $addMetric(
                'Organización y accesos',
                'Solicitudes pendientes',
                $employees->where('is_approved', false)->count(),
                'Esperan aprobación',
            );
        }

        if (CompanyClientResource::canAccess()) {
            $addMetric('Operación', 'Clientes', CompanyClient::query()->count(), 'Vinculados a empresas');
        }

        if (MasterProductResource::canAccess()) {
            $addMetric(
                'Catálogo',
                'Productos',
                MasterProduct::query()->where('type', 'product')->count(),
                'En el catálogo maestro',
            );
            $addMetric(
                'Catálogo',
                'Repuestos',
                MasterProduct::query()->where('type', 'spare_part')->count(),
                'En el catálogo maestro',
            );
        }

        if (CompanyProductResource::canAccess()) {
            $addMetric('Catálogo', 'Asignaciones', CompanyProduct::query()->count(), 'Productos vinculados a empresas');
        }

        if (ValuationResource::canAccess()) {
            $startOfMonth = now()->startOfMonth();
            $endOfMonth = now()->endOfMonth();
            $monthlyValuations = Valuation::query()
                ->visibleTo(Filament::auth()->user())
                ->whereBetween('valued_at', [$startOfMonth, $endOfMonth]);

            $addMetric('Operación', 'Valorizaciones del mes', (clone $monthlyValuations)->count(), 'Registradas este mes');
            $addMetric('Operación', 'Valorizado PEN del mes', (int) (clone $monthlyValuations)->sum('total_pen'), 'En soles peruanos');
        }

        if (QuotationResource::canAccess()) {
            $startOfMonth = now()->startOfMonth();
            $endOfMonth = now()->endOfMonth();
            $monthlyQuotations = Quotation::query()
                ->visibleTo(Filament::auth()->user())
                ->whereBetween('issued_at', [$startOfMonth, $endOfMonth]);

            $addMetric('Operación', 'Cotizaciones del mes', (clone $monthlyQuotations)->count(), 'Emitidas este mes');
        }

        $chartGroups = [];

        foreach ($metricGroups as $group => $metrics) {
            if (count($metrics) < 2) {
                continue;
            }

            $chartGroups[] = [
                'title' => $group,
                'labels' => array_column($metrics, 'label'),
                'values' => array_column($metrics, 'value'),
            ];
        }

        $metrics = array_merge([], ...array_values($metricGroups));

        return [
            'metricGroups' => $metricGroups,
            'metrics' => $metrics,
            'chartGroups' => $chartGroups,
        ];
    }
}

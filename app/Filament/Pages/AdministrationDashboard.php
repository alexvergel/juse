<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Filament\Resources\CompanyProducts\Pages\AssignCompanyProducts;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\Area;
use App\Models\Company;
use App\Models\MasterProduct;
use App\Models\Quotation;
use App\Models\QuotationSetting;
use App\Models\Role;
use App\Models\User;
use App\Models\Valuation;
use App\Services\WorkspaceHealth;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Auth\Access\AuthorizationException;

class AdministrationDashboard extends BaseDashboard
{
    protected static ?string $title = 'Resumen';

    protected static ?string $navigationLabel = 'Resumen';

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
        $addMetric = static function (string $group, string $label, int|float $value, string $detail) use (&$metricGroups): void {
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
            $employees = EmployeeResource::getEloquentQuery()->toBase()
                ->selectRaw('COUNT(*) AS quantity, COUNT(CASE WHEN is_approved = ? THEN 1 END) AS pending', [false])
                ->first();
            $addMetric('Organización y accesos', 'Empleados', (int) $employees->quantity, 'Cuentas del equipo');
            $addMetric(
                'Organización y accesos',
                'Solicitudes pendientes',
                (int) $employees->pending,
                'Esperan aprobación',
            );
        }

        if (CompanyClientResource::canAccess()) {
            $addMetric('Operación', 'Clientes', CompanyClientResource::getEloquentQuery()->distinct()->count('master_client_id'), 'Vinculados a empresas');
        }

        if (MasterProductResource::canAccess()) {
            $catalog = MasterProduct::query()->toBase()
                ->selectRaw('type, COUNT(*) AS quantity')
                ->groupBy('type')
                ->pluck('quantity', 'type');

            $addMetric(
                'Catálogo',
                'Productos',
                (int) $catalog->get('product', 0),
                'En el catálogo maestro',
            );
            $addMetric(
                'Catálogo',
                'Repuestos',
                (int) $catalog->get('spare_part', 0),
                'En el catálogo maestro',
            );
        }

        if (CompanyProductResource::canAccess()) {
            $addMetric('Catálogo', 'Asignaciones', CompanyProductResource::getEloquentQuery()->count(), 'Productos vinculados a empresas');
        }

        if (ValuationResource::canAccess()) {
            $startOfMonth = now()->startOfMonth();
            $endOfMonth = now()->endOfMonth();
            $monthlyValuations = Valuation::query()
                ->visibleTo(Filament::auth()->user())
                ->whereBetween('valued_at', [$startOfMonth, $endOfMonth])
                ->toBase()
                ->selectRaw('COUNT(*) AS quantity, COALESCE(SUM(total_pen), 0) AS total_pen')
                ->first();

            $addMetric('Operación', 'Valorizaciones del mes', (int) $monthlyValuations->quantity, 'Registradas este mes');
            $addMetric('Operación', 'Valorizado PEN del mes', (float) $monthlyValuations->total_pen, 'En soles peruanos');
        }

        if (QuotationResource::canAccess()) {
            $startOfMonth = now()->startOfMonth();
            $endOfMonth = now()->endOfMonth();
            $monthlyQuotations = Quotation::query()
                ->visibleTo(Filament::auth()->user())
                ->whereNotIn('status', ['draft', 'replaced'])
                ->whereBetween('issued_at', [$startOfMonth, $endOfMonth]);

            $addMetric('Operación', 'Cotizaciones del mes', (clone $monthlyQuotations)->count(), 'Emitidas este mes');
        }

        $metrics = collect($metricGroups)->flatten(1)->keyBy('label');
        $chartGroups = [];
        foreach ($metricGroups as $title => $rows) {
            $rows = array_values(array_filter($rows, fn ($row) => ! str_contains($row['label'], 'PEN')));
            if (count($rows) > 1) {
                $chartGroups[] = ['title' => $title, 'labels' => array_column($rows, 'label'), 'values' => array_column($rows, 'value')];
            }
        }

        $links = [
            'Empresas' => 'empresas', 'Empleados' => 'empleados', 'Clientes' => 'clientes-asignados',
            'Solicitudes pendientes' => 'empleados/aprobaciones', 'Roles' => 'roles', 'Áreas' => 'areas',
            'Administradores' => 'administradores', 'Productos' => 'productos-maestros', 'Repuestos' => 'productos-maestros',
            'Asignaciones' => 'productos',
        ];
        $actions = [];
        if (CompanyResource::canCreate()) {
            $actions['Registrar empresa'] = 'empresas/crear';
        }
        if (MasterClientResource::canCreate()) {
            $actions['Registrar cliente'] = 'clientes/crear';
        }
        if (AssignCompanyProducts::canAccess()) {
            $actions['Asignar productos'] = 'productos/asignar';
        }
        if (RoleResource::canAccess()) {
            $actions['Gestionar roles'] = 'roles';
        }
        $pending = $adminInfo = null;
        if ($user->hasRole('super_admin')) {
            $pending = EmployeeResource::getEloquentQuery()->where('is_approved', false)->oldest()->limit(4)->get();
            $adminInfo = [
                'Tipo de cambio' => QuotationSetting::current()->exchange_rate ?: 'Sin configurar',
                'API Perú' => filled(config('services.apiperu.key')) ? 'Token configurado' : 'Sin token',
            ];
            $adminInfo += array_filter(app(WorkspaceHealth::class)->check(true),
                fn ($key) => str_starts_with($key, 'Última copia'), ARRAY_FILTER_USE_KEY);
        }

        return compact('metrics', 'chartGroups', 'links', 'actions', 'pending', 'adminInfo');
    }
}

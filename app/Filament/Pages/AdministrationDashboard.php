<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyMembership;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use App\Models\Valuation;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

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
            $addMetric('Organización y accesos', 'Empresas', Company::query()->count(), 'Registradas en ORBIT');
        }

        if (AreaResource::canAccess()) {
            $addMetric('Organización y accesos', 'Áreas', Area::query()->count(), 'Áreas configuradas');
        }

        if (RoleResource::canAccess()) {
            $addMetric('Organización y accesos', 'Roles', Role::query()->count(), 'Roles disponibles');
        }

        if (UserResource::canAccess()) {
            $addMetric('Organización y accesos', 'Usuarios', User::query()->count(), 'Cuentas registradas');
            $addMetric(
                'Organización y accesos',
                'Solicitudes pendientes',
                User::query()->where('is_approved', false)->count(),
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

        if ($user->can('viewAny', Valuation::class)) {
            $addMetric(
                'Actividad comercial',
                'Valorizaciones',
                Valuation::query()->visibleTo($user)->count(),
                'Registradas en el sistema',
            );
            $addMetric(
                'Actividad comercial',
                'Cotizaciones',
                Quotation::query()->visibleTo($user)->count(),
                'Emitidas en el sistema',
            );
        }

        $activityQuery = Activity::query()
            ->with('causer')
            ->latest('created_at')
            ->latest('id');

        if (! $user->hasRole('super_admin')) {
            $activityQuery->where('subject_type', MasterProduct::class);
        }

        $recentActivity = $activityQuery
            ->limit(8)
            ->get()
            ->map(static function (Activity $activity): array {
                $event = match ($activity->event) {
                    'created' => 'creó',
                    'deleted' => 'eliminó',
                    default => 'actualizó',
                };
                $subject = match ($activity->subject_type) {
                    Company::class => 'una empresa',
                    CompanyClient::class, CompanyMembership::class => 'un registro de empresa',
                    CompanyProduct::class => 'una asignación de producto',
                    MasterProduct::class => 'un producto o repuesto',
                    User::class => 'un usuario',
                    default => 'un registro',
                };

                return [
                    'description' => "{$event} {$subject}",
                    'actor' => $activity->causer instanceof User ? $activity->causer->name : 'Sistema',
                    'created_at' => $activity->created_at,
                ];
            });

        return [
            'metricGroups' => $metricGroups,
            'recentActivity' => $recentActivity,
        ];
    }
}

<?php

namespace App\Filament\Resources\Employees\Actions;

use App\Models\Role;
use App\Models\User;
use App\Services\AdminNotificationService;
use App\Services\PanelCatalog;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeEmployeeRolesAction
{
    public static function make(): Action
    {
        return Action::make('roles')
            ->label('Cambiar roles')
            ->authorize('update')
            ->visible(fn (User $record): bool => $record->is_approved
                && auth()->user()?->hasRole('super_admin') === true)
            ->modalHeading('Cambiar roles del empleado')
            ->modalDescription('Selecciona uno o varios roles con panel activo para este empleado.')
            ->modalSubmitActionLabel('Guardar cambios')
            ->successNotificationTitle('Roles de empleado actualizados')
            ->fillForm(fn (User $record): array => [
                'roles' => $record->roles->modelKeys(),
            ])
            ->schema([
                Select::make('roles')
                    ->label('Roles del empleado')
                    ->multiple()
                    ->required()
                    ->searchable()
                    ->rules(fn (): array => [
                        function (string $attribute, mixed $value, Closure $fail): void {
                            if (
                                ! is_array($value)
                                || count(array_unique($value, SORT_REGULAR)) !== count($value)
                                || array_diff($value, self::assignableRoles()->modelKeys()) !== []
                            ) {
                                $fail('Selecciona uno o varios roles válidos con panel activo.');
                            }
                        },
                    ])
                    ->options(fn (): array => self::assignableRoles()
                        ->mapWithKeys(fn (Role $role): array => [
                            $role->getKey() => $role->display_name.' · '.($role->area?->nombre ?? 'Sin área asignada'),
                        ])
                        ->all()),
            ])
            ->action(function (User $record, array $data, AdminNotificationService $adminNotifications): void {
                abort_unless(
                    auth()->user()?->hasRole('super_admin')
                        && $record->is_approved
                        && ! $record->hasAnyRole(User::ADMINISTRATOR_ROLES),
                    403,
                );

                $roleIds = $data['roles'] ?? null;

                if (! is_array($roleIds) || $roleIds === []) {
                    throw ValidationException::withMessages([
                        'roles' => 'Selecciona al menos un rol válido.',
                    ]);
                }

                [$before, $after] = DB::transaction(function () use ($record, $roleIds): array {
                    $employee = User::query()
                        ->whereKey($record->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    abort_unless(
                        $employee->is_approved && ! $employee->hasAnyRole(User::ADMINISTRATOR_ROLES),
                        403,
                    );

                    $roles = Role::query()
                        ->where('guard_name', 'web')
                        ->whereNotIn('name', User::ADMINISTRATOR_ROLES)
                        ->whereKey($roleIds)
                        ->get()
                        ->filter(fn (Role $role): bool => PanelCatalog::hasAvailablePanel($role->panel_ids));

                    if ($roles->isEmpty() || $roles->count() !== count($roleIds)) {
                        throw ValidationException::withMessages([
                            'roles' => 'Selecciona uno o varios roles válidos con panel activo.',
                        ]);
                    }

                    $before = $employee->roles->pluck('display_name')->join(', ');
                    $after = $roles->pluck('display_name')->join(', ');

                    $employee->syncRoles($roles);
                    activity('accesos')
                        ->performedOn($employee)
                        ->causedBy(auth()->user())
                        ->log('Roles · '.$before.' → '.$after);

                    return [$before, $after];
                });

                $record->refresh();
                $adminNotifications->notifyAdministrators(
                    'Roles de empleado actualizados',
                    "{$record->name}: {$before} → {$after}",
                );
            });
    }

    /**
     * @return Collection<int, Role>
     */
    private static function assignableRoles(): Collection
    {
        return Role::query()
            ->with('area')
            ->where('guard_name', 'web')
            ->whereNotIn('name', User::ADMINISTRATOR_ROLES)
            ->get()
            ->filter(fn (Role $role): bool => PanelCatalog::hasAvailablePanel($role->panel_ids));
    }
}

<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\ResourceNavigation;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminNotificationService;
use App\Services\PanelCatalog;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;

class ViewEmployee extends ViewRecord
{
    protected static string $resource = EmployeeResource::class;

    protected string $view = 'filament.resources.employees.pages.view-employee';

    public function getTitle(): string
    {
        $employee = $this->getRecord();

        return $employee instanceof User && filled($employee->name)
            ? $employee->name
            : 'Ficha de empleado';
    }

    /**
     * @return array{employee: User}
     */
    protected function getViewData(): array
    {
        $employee = $this->getRecord();
        abort_unless($employee instanceof User, 404);

        return ['employee' => $employee];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Regresar')
                ->color('gray')
                ->url(fn (): string => ResourceNavigation::getPreviousPageUrl(EmployeeResource::getUrl('index'))),
            Action::make('roles')
                ->label('Cambiar roles')
                ->visible(fn (User $record) => $record->is_approved && auth()->user()->hasRole('super_admin'))
                ->fillForm(fn (User $record) => ['roles' => $record->roles->modelKeys()])
                ->schema([
                    Select::make('roles')->label('Roles del empleado')
                        ->multiple()->required()->searchable()
                        ->options(fn () => Role::with('area')->where('guard_name', 'web')
                            ->whereNotIn('name', User::ADMINISTRATOR_ROLES)->get()
                            ->filter(fn ($role) => PanelCatalog::hasAvailablePanel($role->panel_ids))
                            ->mapWithKeys(fn ($role) => [$role->id => $role->display_name.' · '.$role->area?->nombre])),
                ])
                ->action(function (User $record, array $data, AdminNotificationService $adminNotifications): void {
                    abort_unless(auth()->user()->hasRole('super_admin') && $record->is_approved && ! $record->hasAnyRole(User::ADMINISTRATOR_ROLES), 403);
                    $roles = Role::where('guard_name', 'web')->whereNotIn('name', User::ADMINISTRATOR_ROLES)
                        ->whereKey($data['roles'])->get()->filter(fn ($role) => PanelCatalog::hasAvailablePanel($role->panel_ids));
                    abort_unless($roles->isNotEmpty() && $roles->count() === count($data['roles']), 422);
                    $before = $record->roles->pluck('display_name')->join(', ');
                    DB::transaction(function () use ($before, $record, $roles): void {
                        $record->syncRoles($roles);
                        activity('accesos')->performedOn($record)->causedBy(auth()->user())->log('Roles · '.$before.' → '.$roles->pluck('display_name')->join(', '));
                    });
                    $record->refresh();
                    $adminNotifications->notifyAdministrators(
                        'Roles de empleado actualizados',
                        "{$record->name}: {$before} → ".$roles->pluck('display_name')->join(', '),
                    );
                }),
            EditAction::make(),
        ];
    }
}

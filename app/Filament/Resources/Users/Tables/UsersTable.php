<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Area;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Services\PanelCatalog;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UsersTable
{
    public static function configure(Table $table, bool $employeeContext = false): Table
    {
        $columns = $employeeContext
            ? self::employeeCardColumns()
            : self::administratorCardColumns();

        $recordActions = [];

        if ($employeeContext) {
            $recordActions[] = ViewAction::make()
                ->label('Ver empleado')
                ->url(fn (User $record): string => EmployeeResource::getUrl('view', ['record' => $record]));
        }

        $recordActions[] = EditAction::make();

        if ($employeeContext) {
            $recordActions[] = self::activationAction();
            $recordActions[] = Action::make('toggleSuspension')
                ->label(fn (User $record) => $record->suspended_at ? 'Reactivar' : 'Suspender')
                ->authorize('update')->requiresConfirmation()
                ->visible(fn (User $record) => $record->is_approved && $record->id !== auth()->id())
                ->action(function (User $record) {
                    abort_unless($record->is_approved && $record->id !== auth()->id() && ! $record->hasAnyRole(User::ADMINISTRATOR_ROLES), 403);
                    $record->forceFill(['suspended_at' => $record->suspended_at ? null : now()])->save();
                    activity('accesos')->performedOn($record)->causedBy(auth()->user())->log($record->suspended_at ? 'Acceso suspendido' : 'Acceso reactivado');
                });
        }

        $recordActions[] = self::deleteAction($employeeContext);

        $table = $table
            ->columns($columns)
            ->defaultSort('is_approved')
            ->filters($employeeContext ? [
                SelectFilter::make('is_approved')
                    ->label('Acceso')
                    ->options([
                        1 => 'Activo',
                        0 => 'Pendiente de activación',
                        'suspended' => 'Suspendido',
                    ])
                    ->query(fn (Builder $query, array $data) => match ((string) ($data['value'] ?? '')) {
                        'suspended' => $query->whereNotNull('suspended_at'),
                        '1' => $query->where('is_approved', true)->whereNull('suspended_at'),
                        '0' => $query->where('is_approved', false),
                        default => $query,
                    }),
                SelectFilter::make('company')->label('Empresa')->searchable()
                    ->options(fn () => Company::orderBy('legal_name')->pluck('legal_name', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null,
                        fn ($q, $id) => $q->whereHas('roles.area.companies', fn ($c) => $c->whereKey($id)))),
                SelectFilter::make('area')
                    ->label('Área')
                    ->options(fn (): array => Area::query()
                        ->orderBy('nombre')
                        ->pluck('nombre', 'id')
                        ->all())
                    ->modifyQueryUsing(function (Builder $query, array $state): void {
                        $areaId = $state['value'] ?? null;

                        if (filled($areaId)) {
                            $query->whereHas(
                                'roles.area',
                                fn (Builder $areas): Builder => $areas->whereKey($areaId),
                            );
                        }
                    }),
                SelectFilter::make('role')
                    ->label('Rol')
                    ->options(fn (): array => Role::query()
                        ->where('guard_name', 'web')
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(fn (Role $role): array => [
                            $role->getKey() => $role->display_name,
                        ])
                        ->all())
                    ->modifyQueryUsing(function (Builder $query, array $state): void {
                        $roleId = $state['value'] ?? null;

                        if (filled($roleId)) {
                            $query->whereHas(
                                'roles',
                                fn (Builder $roles): Builder => $roles->whereKey($roleId),
                            );
                        }
                    }),
            ] : [])
            ->recordActions($recordActions);

        if ($employeeContext) {
            $table
                ->contentGrid([
                    'md' => 2,
                    'xl' => 3,
                    '2xl' => 4,
                ])
                ->recordClasses('employee-card')
                ->emptyStateHeading('No hay empleados registrados')
                ->emptyStateDescription('Registra un empleado o ajusta los filtros para mostrar otros resultados.');
        } else {
            $table
                ->contentGrid([
                    'md' => 2,
                    'xl' => 3,
                    '2xl' => 3,
                ])
                ->recordClasses('administrator-card')
                ->emptyStateHeading('No hay administradores registrados')
                ->emptyStateDescription('Crea un administrador para gestionar los accesos del sistema.');
        }

        return $table;
    }

    /**
     * @return array<int, Stack>
     */
    private static function administratorCardColumns(): array
    {
        return [
            Stack::make([
                Stack::make([
                    Split::make([
                        TextColumn::make('name')
                            ->label('Administrador')
                            ->state(fn (User $record): string => $record->name)
                            ->searchable([
                                'first_names',
                                'paternal_surname',
                                'maternal_surname',
                            ])
                            ->weight(FontWeight::SemiBold)
                            ->wrap()
                            ->extraAttributes(['class' => 'administrator-card__name']),
                        TextColumn::make('is_approved')
                            ->label('Acceso')
                            ->formatStateUsing(fn (bool $state, User $record): string => $record->suspended_at ? 'Suspendido' : ($state ? 'Activo' : 'Pendiente de activación'))
                            ->badge()
                            ->color(fn (bool $state, User $record): string => $record->suspended_at ? 'danger' : ($state ? 'success' : 'warning'))
                            ->grow(false)
                            ->extraAttributes(['class' => 'administrator-card__access']),
                    ])
                        ->extraAttributes(['class' => 'administrator-card__header']),
                    Stack::make([
                        TextColumn::make('username')
                            ->label('Usuario')
                            ->icon(Heroicon::OutlinedUser)
                            ->searchable()
                            ->wrap()
                            ->extraAttributes(['class' => 'administrator-card__username']),
                        TextColumn::make('email')
                            ->label('Correo')
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->searchable()
                            ->wrap()
                            ->extraAttributes(['class' => 'administrator-card__email']),
                    ])
                        ->space(1)
                        ->extraAttributes(['class' => 'administrator-card__identity']),
                    TextColumn::make('roles.display_name')
                        ->label('Roles generales')
                        ->badge()
                        ->placeholder('Sin rol asignado')
                        ->extraAttributes(['class' => 'administrator-card__roles']),
                ])
                    ->space(2)
                    ->extraAttributes(['class' => 'administrator-card__content']),
            ])
                ->extraAttributes(['class' => 'administrator-card__layout']),
        ];
    }

    /**
     * @return array<int, Stack>
     */
    private static function employeeCardColumns(): array
    {
        return [
            Stack::make([
                Stack::make([
                    TextColumn::make('name')
                        ->label('Empleado')
                        ->state(fn (User $record): string => $record->name)
                        ->searchable([
                            'first_names',
                            'paternal_surname',
                            'maternal_surname',
                        ])
                        ->weight(FontWeight::SemiBold)
                        ->wrap()
                        ->extraAttributes(['class' => 'employee-card__name']),
                    Split::make([
                        TextColumn::make('username')
                            ->label('Usuario')
                            ->icon(Heroicon::OutlinedUser)
                            ->searchable()
                            ->grow(false)
                            ->extraAttributes(['class' => 'employee-card__username']),
                        TextColumn::make('is_approved')
                            ->label('Acceso')
                            ->formatStateUsing(fn (bool $state, User $record): string => $record->suspended_at ? 'Suspendido' : ($state ? 'Activo' : 'Pendiente'))
                            ->badge()
                            ->color(fn (bool $state, User $record): string => $record->suspended_at ? 'danger' : ($state ? 'success' : 'warning'))
                            ->grow(false),
                    ])
                        ->extraAttributes(['class' => 'employee-card__identity']),
                    Stack::make([
                        TextColumn::make('email')
                            ->label('Correo')
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->searchable()
                            ->wrap()
                            ->extraAttributes(['class' => 'employee-card__email']),
                        TextColumn::make('roles.display_name')
                            ->label('Roles')
                            ->badge()
                            ->placeholder('Sin rol asignado')
                            ->extraAttributes(['class' => 'employee-card__roles']),
                        TextColumn::make('roles.area.nombre')
                            ->label('Área')
                            ->listWithLineBreaks()
                            ->placeholder('Sin área asignada')
                            ->extraAttributes(['class' => 'employee-card__area']),
                        TextColumn::make('roles.area.companies')
                            ->label('Empresas del área')
                            ->state(fn (User $record): array => $record->roles
                                ->flatMap(fn (Role $role): array => $role->area?->companies
                                    ->pluck('legal_name')
                                    ->all() ?? [])
                                ->unique()
                                ->values()
                                ->all())
                            ->listWithLineBreaks()
                            ->placeholder('Sin empresas asignadas')
                            ->extraAttributes(['class' => 'employee-card__companies']),
                    ])
                        ->space(1)
                        ->extraAttributes(['class' => 'employee-card__details']),
                ])
                    ->space(1)
                    ->extraAttributes(['class' => 'employee-card__content']),
            ])
                ->extraAttributes(['class' => 'employee-card__layout']),
        ];
    }

    private static function activationAction(): Action
    {
        return Action::make('activate')
            ->label('Activar acceso')
            ->authorize('update')
            ->visible(fn (User $record): bool => ! $record->is_approved)
            ->modalHeading('Aprobar acceso del trabajador')
            ->modalDescription('Selecciona el área y el rol. Los paneles configurados en el rol determinan dónde podrá ingresar y sus permisos definen las funciones disponibles.')
            ->modalSubmitActionLabel('Activar cuenta')
            ->successNotificationTitle('Cuenta activada y rol asignado')
            ->schema([
                Select::make('area_id')
                    ->label('Área')
                    ->options(fn (): array => Area::query()
                        ->orderBy('nombre')
                        ->pluck('nombre', 'id')
                        ->all())
                    ->live()
                    ->afterStateUpdated(function (Set $set): void {
                        $set('role_id', null);
                    })
                    ->searchable()
                    ->required(),
                Select::make('role_id')
                    ->label('Rol')
                    ->options(fn (Get $get): array => Role::query()
                        ->where('area_id', $get('area_id'))
                        ->where('guard_name', 'web')
                        ->whereNotIn('name', User::ADMINISTRATOR_ROLES)
                        ->orderBy('name')
                        ->get()
                        ->filter(fn (Role $role): bool => PanelCatalog::hasAvailablePanel($role->panel_ids))
                        ->mapWithKeys(fn (Role $role): array => [
                            $role->getKey() => $role->display_name.' · '.(
                                PanelCatalog::labels($role->panel_ids) ?: 'Sin panel asignado'
                            ),
                        ])
                        ->all())
                    ->helperText('Solo se muestran roles con al menos un panel activo configurado.')
                    ->searchable()
                    ->disabled(fn (Get $get): bool => blank($get('area_id')))
                    ->required(),
            ])
            ->action(function (User $record, array $data): void {
                DB::transaction(function () use ($record, $data): void {
                    $user = User::query()
                        ->whereKey($record->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($user->is_approved) {
                        throw ValidationException::withMessages([
                            'area_id' => 'Esta cuenta ya fue activada por otro administrador.',
                        ]);
                    }

                    $area = Area::query()->find($data['area_id'] ?? null);

                    if (! $area instanceof Area) {
                        throw ValidationException::withMessages([
                            'area_id' => 'Selecciona un área válida.',
                        ]);
                    }

                    $role = Role::query()
                        ->where('guard_name', 'web')
                        ->where('area_id', $area->getKey())
                        ->whereNotIn('name', User::ADMINISTRATOR_ROLES)
                        ->find($data['role_id'] ?? null);

                    if (! $role instanceof Role) {
                        throw ValidationException::withMessages([
                            'role_id' => 'Selecciona un rol válido para el área indicada.',
                        ]);
                    }

                    if (! PanelCatalog::hasAvailablePanel($role->panel_ids)) {
                        throw ValidationException::withMessages([
                            'role_id' => 'El rol seleccionado no tiene un panel activo. Configura primero los paneles del rol.',
                        ]);
                    }

                    $user->syncRoles($role);
                    activity('accesos')->performedOn($user)->causedBy(auth()->user())->log('Rol asignado · '.$role->display_name);
                    $user->is_approved = true;
                    $user->save();
                });
            });
    }

    private static function deleteAction(bool $employeeContext): DeleteAction
    {
        $subject = $employeeContext ? 'empleado' : 'administrador';

        return DeleteAction::make()
            ->label('Dar de baja')
            ->authorize('delete')
            ->modalHeading("Dar de baja al {$subject}")
            ->modalDescription(
                fn (User $record): string => "Se desactivará la cuenta de {$record->name}. Sus valorizaciones y demás registros históricos se conservarán.",
            )
            ->modalSubmitActionLabel('Confirmar baja')
            ->successNotificationTitle($employeeContext ? 'Empleado dado de baja' : 'Administrador dado de baja')
            ->schema([
                TextInput::make('confirmation_password')
                    ->label('Contraseña de la cuenta')
                    ->password()
                    ->autocomplete('off')
                    ->required()
                    ->helperText('Ingresa la contraseña de la cuenta seleccionada. No se almacena.')
                    ->rules(fn (User $record): array => [
                        function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                            if (! Hash::check((string) $value, $record->password)) {
                                $fail('La contraseña no coincide con la cuenta seleccionada.');
                            }
                        },
                    ]),
            ])
            ->using(function (User $record): ?bool {
                return DB::transaction(function () use ($record): ?bool {
                    $activeSuperAdmins = User::query()
                        ->whereHas('roles', fn (Builder $query): Builder => $query
                            ->where('name', 'super_admin')
                            ->where('guard_name', 'web'))
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get(['id']);

                    $userToDelete = User::query()
                        ->whereKey($record->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($userToDelete->hasRole('super_admin') && $activeSuperAdmins->count() <= 1) {
                        throw ValidationException::withMessages([
                            'confirmation_password' => 'No se puede dar de baja al último administrador principal.',
                        ]);
                    }

                    return $userToDelete->delete();
                });
            });
    }
}

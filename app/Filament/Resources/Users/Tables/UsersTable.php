<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Services\PanelCatalog;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
        $columns = [
            TextColumn::make('first_names')
                ->label('Nombres completos')
                ->searchable(),
            TextColumn::make('paternal_surname')
                ->label('Apellido paterno')
                ->searchable(),
            TextColumn::make('maternal_surname')
                ->label('Apellido materno')
                ->searchable(),
            TextColumn::make('username')
                ->label('Usuario')
                ->searchable(),
            TextColumn::make('is_approved')
                ->label('Acceso')
                ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'Pendiente de activación')
                ->badge()
                ->color(fn (bool $state): string => $state ? 'success' : 'warning'),
            TextColumn::make('email')
                ->label('Correo')
                ->searchable(),
            TextColumn::make('roles.display_name')
                ->label($employeeContext ? 'Roles asignados' : 'Roles generales')
                ->badge(),
            TextColumn::make('created_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];

        if ($employeeContext) {
            $columns[] = TextColumn::make('roles.area.nombre')
                ->label('Área')
                ->listWithLineBreaks()
                ->placeholder('Sin área asignada');

            $columns[] = TextColumn::make('companyMemberships')
                ->label('Empresas vinculadas')
                ->state(fn (User $record): array => $record->companyMemberships
                    ->filter(fn (CompanyMembership $membership): bool => $membership->is_active
                        && $membership->company instanceof Company)
                    ->map(fn (CompanyMembership $membership): string => $membership->company->legal_name)
                    ->values()
                    ->all())
                ->listWithLineBreaks()
                ->placeholder('Sin empresa asignada');
        }

        $recordActions = [EditAction::make()];

        if ($employeeContext) {
            $recordActions[] = self::activationAction();
        }

        $recordActions[] = self::deleteAction($employeeContext);

        return $table
            ->columns($columns)
            ->defaultSort('is_approved')
            ->filters($employeeContext ? [
                SelectFilter::make('is_approved')
                    ->label('Acceso')
                    ->options([
                        1 => 'Activo',
                        0 => 'Pendiente de activación',
                    ]),
            ] : [])
            ->recordActions($recordActions);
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

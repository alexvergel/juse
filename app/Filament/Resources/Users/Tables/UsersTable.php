<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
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
                TextColumn::make('name')
                    ->label('Nombre mostrado')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable(),
                TextColumn::make('roles.display_name')
                    ->label('Roles generales')
                    ->badge(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('is_approved')
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('activate')
                    ->label('Activar acceso')
                    ->authorize('update')
                    ->visible(fn (User $record): bool => ! $record->is_approved)
                    ->modalHeading('Aprobar acceso del trabajador')
                    ->modalDescription('Selecciona la empresa y el rol que tendrá. El usuario podrá ingresar después de confirmar esta asignación.')
                    ->modalSubmitActionLabel('Activar cuenta')
                    ->successNotificationTitle('Cuenta activada y permisos asignados')
                    ->schema([
                        Select::make('company_id')
                            ->label('Empresa')
                            ->options(fn (): array => Company::query()
                                ->where('is_active', true)
                                ->orderBy('legal_name')
                                ->pluck('legal_name', 'id')
                                ->all())
                            ->searchable()
                            ->required(),
                        Select::make('role_id')
                            ->label('Rol y permisos')
                            ->options(fn (): array => Role::query()
                                ->where('guard_name', 'web')
                                ->whereNotIn('name', ['super_admin', 'catalog_manager'])
                                ->with('area')
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Role $role): array => [
                                    $role->getKey() => $role->area === null
                                        ? $role->display_name
                                        : "{$role->area->nombre} · {$role->display_name}",
                                ])
                                ->all())
                            ->searchable()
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
                                    'company_id' => 'Esta cuenta ya fue activada por otro administrador.',
                                ]);
                            }

                            $company = Company::query()
                                ->where('is_active', true)
                                ->findOrFail($data['company_id']);
                            $role = Role::query()
                                ->where('guard_name', 'web')
                                ->whereNotIn('name', ['super_admin', 'catalog_manager'])
                                ->findOrFail($data['role_id']);

                            CompanyMembership::query()->updateOrCreate(
                                [
                                    'company_id' => $company->getKey(),
                                    'user_id' => $user->getKey(),
                                ],
                                [
                                    'role_id' => $role->getKey(),
                                    'is_active' => true,
                                ],
                            );

                            $user->is_approved = true;
                            $user->save();
                        });
                    }),
                DeleteAction::make()
                    ->label('Dar de baja')
                    ->authorize('delete')
                    ->modalHeading('Dar de baja al usuario')
                    ->modalDescription(
                        fn (User $record): string => "Se desactivará la cuenta de {$record->name}. Sus valorizaciones y demás registros históricos se conservarán.",
                    )
                    ->modalSubmitActionLabel('Confirmar baja')
                    ->successNotificationTitle('Usuario dado de baja')
                    ->schema([
                        TextInput::make('confirmation_password')
                            ->label('Contraseña de la cuenta')
                            ->password()
                            ->autocomplete('off')
                            ->required()
                            ->helperText('Ingresa la contraseña del usuario seleccionado. No se almacena.')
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
                    }),
            ]);
    }
}

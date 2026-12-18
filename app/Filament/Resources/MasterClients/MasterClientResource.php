<?php

namespace App\Filament\Resources\MasterClients;

use App\Filament\Resources\CompanyClients\Pages\AssignCompanyClients;
use App\Filament\Resources\MasterClients\Pages\CreateMasterClient;
use App\Filament\Resources\MasterClients\Pages\EditMasterClient;
use App\Filament\Resources\MasterClients\Pages\ListMasterClients;
use App\Filament\Resources\MasterClients\Pages\ViewMasterClient;
use App\Filament\Resources\MasterClients\Schemas\MasterClientForm;
use App\Filament\Resources\MasterClients\Tables\MasterClientsTable;
use App\Models\MasterClient;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MasterClientResource extends Resource
{
    protected static ?string $model = MasterClient::class;

    protected static ?string $slug = 'clientes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Clientes';

    protected static ?string $modelLabel = 'cliente';

    protected static ?string $pluralModelLabel = 'clientes';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        $companyId = request()->integer('empresa');

        if ($companyId > 0) {
            $query->whereHas(
                'companyClients',
                fn (Builder $associationQuery): Builder => $associationQuery->where('company_id', $companyId),
            );
        }

        if ($user->hasRole('super_admin')) {
            return $query;
        }

        $viewableCompanyIds = $user->accessibleCompanies(['clients.view'])->select('companies.id');

        return $query
            ->where(function (Builder $clientQuery) use ($user, $viewableCompanyIds): void {
                $clientQuery
                    ->whereHas(
                        'companyClients',
                        fn (Builder $associationQuery): Builder => $associationQuery->whereIn('company_id', $viewableCompanyIds),
                    )
                    ->orWhere(function (Builder $ownedClientQuery) use ($user): void {
                        $ownedClientQuery
                            ->where('created_by', $user->getKey())
                            ->whereDoesntHave('companyClients');
                    });
            });
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return MasterClientForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MasterClientsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMasterClients::route('/'),
            'assign' => AssignCompanyClients::route('/asignar'),
            'create' => CreateMasterClient::route('/crear'),
            'view' => ViewMasterClient::route('/{record}'),
            'edit' => EditMasterClient::route('/{record}/editar'),
        ];
    }
}

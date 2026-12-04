<?php

namespace App\Filament\Resources\CompanyClients;

use App\Filament\Resources\CompanyClients\Pages\CreateCompanyClient;
use App\Filament\Resources\CompanyClients\Pages\EditCompanyClient;
use App\Filament\Resources\CompanyClients\Pages\ListCompanyClients;
use App\Filament\Resources\CompanyClients\Schemas\CompanyClientForm;
use App\Filament\Resources\CompanyClients\Tables\CompanyClientsTable;
use App\Models\CompanyClient;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CompanyClientResource extends Resource
{
    protected static ?string $model = CompanyClient::class;

    protected static ?string $slug = 'clientes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Clientes';

    protected static string|\UnitEnum|null $navigationGroup = 'Datos maestros';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'cliente';

    protected static ?string $pluralModelLabel = 'clientes';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['company', 'masterClient']);
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        $companyId = request()->integer('empresa');

        if ($companyId > 0) {
            $query->where('company_clients.company_id', $companyId);
        }

        if ($user->hasRole('super_admin')) {
            return $query;
        }

        return $query->whereIn(
            'company_clients.company_id',
            $user->companyMemberships()
                ->where('is_active', true)
                ->whereHas('company', fn (Builder $companyQuery) => $companyQuery->where('is_active', true))
                ->whereHas('role.permissions', fn (Builder $roleQuery) => $roleQuery->where('name', 'clients.view'))
                ->select('company_id'),
        );
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return CompanyClientForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompanyClientsTable::configure($table);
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
            'index' => ListCompanyClients::route('/'),
            'create' => CreateCompanyClient::route('/crear'),
            'edit' => EditCompanyClient::route('/{record}/editar'),
        ];
    }
}

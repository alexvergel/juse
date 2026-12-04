<?php

namespace App\Filament\Resources\CompanyMemberships;

use App\Filament\Resources\CompanyMemberships\Pages\CreateCompanyMembership;
use App\Filament\Resources\CompanyMemberships\Pages\EditCompanyMembership;
use App\Filament\Resources\CompanyMemberships\Pages\ListCompanyMemberships;
use App\Filament\Resources\CompanyMemberships\Schemas\CompanyMembershipForm;
use App\Filament\Resources\CompanyMemberships\Tables\CompanyMembershipsTable;
use App\Models\CompanyMembership;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CompanyMembershipResource extends Resource
{
    protected static ?string $model = CompanyMembership::class;

    protected static ?string $slug = 'accesos-empresas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Accesos a empresas';

    protected static string|\UnitEnum|null $navigationGroup = 'Accesos';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'acceso a empresa';

    protected static ?string $pluralModelLabel = 'accesos a empresas';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('super_admin')) {
            return $query;
        }

        return $query->whereIn(
            'company_user.company_id',
            $user->companyMemberships()
                ->where('is_active', true)
                ->whereHas('company', fn (Builder $companyQuery) => $companyQuery->where('is_active', true))
                ->whereHas('role.permissions', fn (Builder $roleQuery) => $roleQuery->where('name', 'companies.users.manage'))
                ->select('company_id'),
        );
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return CompanyMembershipForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompanyMembershipsTable::configure($table);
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
            'index' => ListCompanyMemberships::route('/'),
            'create' => CreateCompanyMembership::route('/crear'),
            'edit' => EditCompanyMembership::route('/{record}/editar'),
        ];
    }
}

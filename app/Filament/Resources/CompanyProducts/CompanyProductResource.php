<?php

namespace App\Filament\Resources\CompanyProducts;

use App\Filament\Resources\CompanyProducts\Pages\CreateCompanyProduct;
use App\Filament\Resources\CompanyProducts\Pages\EditCompanyProduct;
use App\Filament\Resources\CompanyProducts\Pages\ListCompanyProducts;
use App\Filament\Resources\CompanyProducts\Schemas\CompanyProductForm;
use App\Filament\Resources\CompanyProducts\Tables\CompanyProductsTable;
use App\Models\CompanyProduct;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CompanyProductResource extends Resource
{
    protected static ?string $model = CompanyProduct::class;

    protected static ?string $slug = 'productos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Catálogo por empresa';

    protected static string|\UnitEnum|null $navigationGroup = 'Datos maestros';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'producto de empresa';

    protected static ?string $pluralModelLabel = 'catálogo por empresa';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['company', 'masterProduct']);
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return $query->whereRaw('1 = 0');
        }

        $companyId = request()->integer('empresa');

        if ($companyId > 0) {
            $query->where('company_products.company_id', $companyId);
        }

        if ($user->hasRole('super_admin')) {
            return $query;
        }

        return $query->whereIn(
            'company_products.company_id',
            $user->companyMemberships()
                ->where('is_active', true)
                ->whereHas('company', fn (Builder $companyQuery) => $companyQuery->where('is_active', true))
                ->whereHas('role.permissions', fn (Builder $roleQuery) => $roleQuery->where('name', 'company_catalog.view'))
                ->select('company_id'),
        );
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return CompanyProductForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompanyProductsTable::configure($table);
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
            'index' => ListCompanyProducts::route('/'),
            'create' => CreateCompanyProduct::route('/crear'),
            'edit' => EditCompanyProduct::route('/{record}/editar'),
        ];
    }
}

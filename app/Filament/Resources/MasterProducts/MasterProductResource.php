<?php

namespace App\Filament\Resources\MasterProducts;

use App\Filament\Resources\MasterProducts\Pages\CreateMasterProduct;
use App\Filament\Resources\MasterProducts\Pages\EditMasterProduct;
use App\Filament\Resources\MasterProducts\Pages\ListMasterProducts;
use App\Filament\Resources\MasterProducts\Pages\ViewMasterProduct;
use App\Filament\Resources\MasterProducts\Schemas\MasterProductForm;
use App\Filament\Resources\MasterProducts\Tables\MasterProductsTable;
use App\Models\MasterProduct;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MasterProductResource extends Resource
{
    protected static ?string $model = MasterProduct::class;

    protected static ?string $slug = 'productos-maestros';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Productos y repuestos';

    protected static string|\UnitEnum|null $navigationGroup = 'Datos maestros';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'producto';

    protected static ?string $pluralModelLabel = 'catálogo maestro';

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return MasterProductForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MasterProductsTable::configure($table);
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
            'index' => ListMasterProducts::route('/'),
            'create' => CreateMasterProduct::route('/crear'),
            'view' => ViewMasterProduct::route('/{record}'),
            'edit' => EditMasterProduct::route('/{record}/editar'),
        ];
    }
}

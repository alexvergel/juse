<?php

namespace App\Filament\Resources\CompanyClients;

use App\Filament\Resources\CompanyClients\Pages\ManageCompanyClientsReadOnly;
use App\Filament\Resources\CompanyClients\Tables\CompanyClientsTable;
use App\Models\CompanyClient;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CompanyClientReadOnlyResource extends CompanyClientResource
{
    protected static ?string $model = CompanyClient::class;

    protected static ?string $slug = 'clientes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Clientes';

    protected static string|\UnitEnum|null $navigationGroup = 'Cotización';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'cliente';

    protected static ?string $pluralModelLabel = 'clientes';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return CompanyClientsTable::configure($table, readOnly: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCompanyClientsReadOnly::route('/'),
        ];
    }
}

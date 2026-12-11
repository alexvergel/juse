<?php

namespace App\Filament\Resources\AreaCompanyAssignments;

use App\Filament\Resources\AreaCompanyAssignments\Pages\EditAreaCompanyAssignment;
use App\Filament\Resources\AreaCompanyAssignments\Pages\ListAreaCompanyAssignments;
use App\Filament\Resources\AreaCompanyAssignments\Schemas\AreaCompanyAssignmentForm;
use App\Filament\Resources\AreaCompanyAssignments\Tables\AreaCompanyAssignmentsTable;
use App\Models\Area;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AreaCompanyAssignmentResource extends Resource
{
    protected static ?string $model = Area::class;

    protected static ?string $slug = 'asignacion-empresas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPathRoundedSquare;

    protected static ?string $navigationLabel = 'Asignación empresas';

    protected static ?string $modelLabel = 'Asignación empresas';

    protected static ?string $pluralModelLabel = 'Asignación empresas';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('companies');
    }

    public static function form(Schema $schema): Schema
    {
        return AreaCompanyAssignmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AreaCompanyAssignmentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAreaCompanyAssignments::route('/'),
            'edit' => EditAreaCompanyAssignment::route('/{record}/editar'),
        ];
    }
}

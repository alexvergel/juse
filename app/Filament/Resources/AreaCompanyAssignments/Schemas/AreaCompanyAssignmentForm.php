<?php

namespace App\Filament\Resources\AreaCompanyAssignments\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class AreaCompanyAssignmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Empresas vinculadas')
                    ->description('Selecciona las empresas disponibles para esta área.')
                    ->icon(Heroicon::OutlinedBuildingOffice)
                    ->schema([
                        CheckboxList::make('companies')
                            ->label('Empresas')
                            ->relationship(titleAttribute: 'legal_name', modifyQueryUsing: fn ($query) => $query->newestRegistrations())
                            ->searchable()
                            ->bulkToggleable()
                            ->columns(2),
                    ]),
            ]);
    }
}

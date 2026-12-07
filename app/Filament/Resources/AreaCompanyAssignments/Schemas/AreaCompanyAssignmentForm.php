<?php

namespace App\Filament\Resources\AreaCompanyAssignments\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Schema;

class AreaCompanyAssignmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                CheckboxList::make('companies')
                    ->label('Empresas con las que trabajará esta área')
                    ->relationship(titleAttribute: 'legal_name')
                    ->searchable()
                    ->bulkToggleable()
                    ->columns(2),
            ]);
    }
}

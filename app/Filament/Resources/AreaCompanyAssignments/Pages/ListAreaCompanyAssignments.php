<?php

namespace App\Filament\Resources\AreaCompanyAssignments\Pages;

use App\Filament\Resources\AreaCompanyAssignments\AreaCompanyAssignmentResource;
use Filament\Resources\Pages\ListRecords;

class ListAreaCompanyAssignments extends ListRecords
{
    protected static string $resource = AreaCompanyAssignmentResource::class;

    public function getSubheading(): ?string
    {
        return 'Consulta las empresas vinculadas a cada área y actualiza la selección cuando sea necesario.';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}

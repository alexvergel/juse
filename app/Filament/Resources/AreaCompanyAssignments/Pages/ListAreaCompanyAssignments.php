<?php

namespace App\Filament\Resources\AreaCompanyAssignments\Pages;

use App\Filament\Resources\AreaCompanyAssignments\AreaCompanyAssignmentResource;
use Filament\Resources\Pages\ListRecords;

class ListAreaCompanyAssignments extends ListRecords
{
    protected static string $resource = AreaCompanyAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

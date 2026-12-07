<?php

namespace App\Filament\Resources\AreaCompanyAssignments\Pages;

use App\Filament\Resources\AreaCompanyAssignments\AreaCompanyAssignmentResource;
use Filament\Resources\Pages\EditRecord;

class EditAreaCompanyAssignment extends EditRecord
{
    protected static string $resource = AreaCompanyAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

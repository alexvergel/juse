<?php

namespace App\Filament\Resources\CompanyClients\Pages;

use App\Filament\Resources\CompanyClients\CompanyClientReadOnlyResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCompanyClientsReadOnly extends ManageRecords
{
    protected static string $resource = CompanyClientReadOnlyResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

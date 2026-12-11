<?php

namespace App\Filament\Resources\CompanyClients\Pages;

use App\Filament\Resources\CompanyClients\CompanyClientResource;
use Filament\Resources\Pages\ListRecords;

class ListCompanyClients extends ListRecords
{
    protected static string $resource = CompanyClientResource::class;
}

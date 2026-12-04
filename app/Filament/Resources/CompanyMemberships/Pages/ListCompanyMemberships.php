<?php

namespace App\Filament\Resources\CompanyMemberships\Pages;

use App\Filament\Resources\CompanyMemberships\CompanyMembershipResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCompanyMemberships extends ListRecords
{
    protected static string $resource = CompanyMembershipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

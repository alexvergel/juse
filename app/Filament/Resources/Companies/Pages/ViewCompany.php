<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\ResourceNavigation;
use App\Models\Company;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewCompany extends ViewRecord
{
    protected static string $resource = CompanyResource::class;

    protected string $view = 'filament.resources.companies.pages.view-company';

    public function getTitle(): string
    {
        $company = $this->getRecord();

        return $company instanceof Company && filled($company->legal_name)
            ? $company->legal_name
            : 'Ficha de empresa';
    }

    /**
     * @return array{company: Company}
     */
    protected function getViewData(): array
    {
        $company = $this->getRecord();
        abort_unless($company instanceof Company, 404);

        return ['company' => $company];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Regresar')
                ->color('gray')
                ->url(fn (): string => ResourceNavigation::getPreviousPageUrl(CompanyResource::getUrl('index'))),
        ];
    }
}

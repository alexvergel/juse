<?php

namespace App\Filament\Resources\MasterClients\Pages;

use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Filament\Resources\ResourceNavigation;
use App\Models\MasterClient;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMasterClient extends ViewRecord
{
    protected static string $resource = MasterClientResource::class;

    protected string $view = 'filament.resources.master-clients.pages.view-master-client';

    public function getTitle(): string
    {
        $client = $this->getRecord();

        return $client instanceof MasterClient && filled($client->legal_name)
            ? $client->legal_name
            : 'Ficha de cliente';
    }

    /**
     * @return array{client: MasterClient}
     */
    protected function getViewData(): array
    {
        $client = $this->getRecord();
        abort_unless($client instanceof MasterClient, 404);

        return ['client' => $client];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Regresar')
                ->color('gray')
                ->url(fn (): string => ResourceNavigation::getPreviousPageUrl(MasterClientResource::getUrl('index'))),
            EditAction::make(),
        ];
    }
}

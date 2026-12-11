<?php

namespace App\Filament\Resources\MasterClients\Pages;

use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Filament\Resources\MasterClients\Schemas\MasterClientForm;
use App\Models\MasterClient;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;

class EditMasterClient extends EditRecord
{
    protected static string $resource = MasterClientResource::class;

    public function form(Schema $schema): Schema
    {
        return MasterClientForm::configure(
            $schema,
            $this->getRecord() instanceof MasterClient ? $this->getRecord() : null,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->authorize('delete')
                ->authorizationTooltip(),
        ];
    }
}

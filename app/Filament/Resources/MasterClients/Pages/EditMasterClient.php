<?php

namespace App\Filament\Resources\MasterClients\Pages;

use App\Filament\Concerns\ChecksConcurrentEdits;
use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Filament\Resources\MasterClients\Schemas\MasterClientForm;
use App\Models\MasterClient;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;

class EditMasterClient extends EditRecord
{
    use ChecksConcurrentEdits;

    protected static string $resource = MasterClientResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $user->hasRole('super_admin')) {
            unset($data['email_password']);
        }

        return $data;
    }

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
            $this->getSaveFormAction()->formId('form'),
            $this->getCancelFormAction(),
            DeleteAction::make()
                ->authorize('delete')
                ->authorizationTooltip(),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }
}

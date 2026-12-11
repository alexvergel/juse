<?php

namespace App\Filament\Resources\Valuations\Pages;

use App\Actions\Valuations\SaveValuation as SaveValuationAction;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\QuotationSetting;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

class CreateValuation extends CreateRecord
{
    protected static string $resource = ValuationResource::class;

    public static bool $formActionsAreSticky = true;

    public function getTitle(): string
    {
        return 'Nueva valorización';
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Guardar valorización');
    }

    protected function handleRecordCreation(array $data): Model
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $data['exchange_rate'] = QuotationSetting::current()->exchange_rate;

        return app(SaveValuationAction::class)->handle($user, $data);
    }
}

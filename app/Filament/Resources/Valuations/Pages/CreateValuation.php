<?php

namespace App\Filament\Resources\Valuations\Pages;

use App\Actions\Valuations\SaveValuation as SaveValuationAction;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

class CreateValuation extends CreateRecord
{
    protected static string $resource = ValuationResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        return app(SaveValuationAction::class)->handle($user, $data);
    }
}

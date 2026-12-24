<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\ResourceNavigation;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected string $view = 'filament.resources.users.pages.view-user';

    public function getTitle(): string
    {
        $administrator = $this->getRecord();

        return $administrator instanceof User && filled($administrator->name)
            ? $administrator->name
            : 'Ficha de administrador';
    }

    /**
     * @return array{administrator: User}
     */
    protected function getViewData(): array
    {
        $administrator = $this->getRecord();
        abort_unless($administrator instanceof User, 404);

        $administrator->loadMissing('roles.permissions');

        return ['administrator' => $administrator];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Regresar')
                ->color('gray')
                ->url(fn (): string => ResourceNavigation::getPreviousPageUrl(UserResource::getUrl('index'))),
            EditAction::make()
                ->label('Editar administrador')
                ->button(),
        ];
    }
}

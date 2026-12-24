<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\Actions\ChangeEmployeeRolesAction;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\ResourceNavigation;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEmployee extends ViewRecord
{
    protected static string $resource = EmployeeResource::class;

    protected string $view = 'filament.resources.employees.pages.view-employee';

    public function getTitle(): string
    {
        $employee = $this->getRecord();

        return $employee instanceof User && filled($employee->name)
            ? $employee->name
            : 'Ficha de empleado';
    }

    /**
     * @return array{employee: User}
     */
    protected function getViewData(): array
    {
        $employee = $this->getRecord();
        abort_unless($employee instanceof User, 404);

        return ['employee' => $employee];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Regresar')
                ->color('gray')
                ->url(fn (): string => ResourceNavigation::getPreviousPageUrl(EmployeeResource::getUrl('index'))),
            ChangeEmployeeRolesAction::make(),
            EditAction::make(),
        ];
    }
}

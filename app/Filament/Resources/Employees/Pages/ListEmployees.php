<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

class ListEmployees extends ListRecords
{
    protected static string $resource = EmployeeResource::class;

    public function getTabs(): array
    {
        return [
            'todos' => Tab::make('Todos'),
            'activos' => Tab::make('Activos')->modifyQueryUsing(fn ($query) => $query->where('is_approved', true)->whereNull('suspended_at')),
            'pendientes' => Tab::make('Pendientes')->modifyQueryUsing(fn ($query) => $query->where('is_approved', false)),
            'suspendidos' => Tab::make('Suspendidos')->modifyQueryUsing(fn ($query) => $query->whereNotNull('suspended_at')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nuevo empleado'),
            Action::make('approvals')->color('gray')
                ->label('Aprobaciones')
                ->icon(Heroicon::OutlinedClock)
                ->url(fn (): string => route('filament.administracion.resources.empleados.aprobaciones'))
                ->visible(fn (): bool => ManageEmployeeApprovals::canAccess()),
        ];
    }
}

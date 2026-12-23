<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;

    public function getSubheading(): ?string
    {
        return 'La cuenta quedará pendiente hasta que asignes un rol en Aprobaciones.';
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Empleado registrado. Activa su cuenta en Aprobaciones.';
    }

    protected function handleRecordCreation(array $data): User
    {
        $employee = new User($data);
        $employee->is_approved = false;
        $employee->save();

        return $employee;
    }
}

<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Filament\Resources\Users\Schemas\UserForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del empleado')
                    ->columns(2)
                    ->schema(UserForm::employeeFields()),
                Section::make('Cuenta de acceso')
                    ->columns(2)
                    ->schema(UserForm::accountFields()),
            ]);
    }
}

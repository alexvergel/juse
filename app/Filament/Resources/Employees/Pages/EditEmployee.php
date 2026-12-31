<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Concerns\ChecksConcurrentEdits;
use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\EditRecord;

class EditEmployee extends EditRecord
{
    use ChecksConcurrentEdits;

    protected static string $resource = EmployeeResource::class;
}

<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ManageEmployeeApprovals extends ListRecords
{
    protected static string $resource = EmployeeResource::class;

    protected static ?string $title = 'Aprobaciones de empleados';

    protected static ?string $navigationLabel = 'Aprobar empleados';

    protected static ?int $navigationSort = 8;

    protected static ?string $slug = 'aprobaciones';

    public function getTitle(): string
    {
        return 'Aprobaciones de empleados';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->modifyQueryUsing(
                fn (Builder $query): Builder => $query->where('is_approved', false),
            );
    }

    public static function canAccess(array $parameters = []): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }
}

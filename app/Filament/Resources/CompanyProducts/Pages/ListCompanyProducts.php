<?php

namespace App\Filament\Resources\CompanyProducts\Pages;

use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Models\CompanyProduct;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCompanyProducts extends ListRecords
{
    protected static string $resource = CompanyProductResource::class;

    public function getSubheading(): ?string
    {
        return 'Distribuye productos al azar entre sus familias, revisa la selección y confirma. El catálogo maestro permanece intacto.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('assignProducts')
                ->label('Asignar productos')
                ->url(CompanyProductResource::getUrl('assign'))
                ->visible(fn (): bool => auth()->user()?->can('create', CompanyProduct::class) ?? false),
            CreateAction::make()
                ->label('Asignar un producto'),
        ];
    }
}

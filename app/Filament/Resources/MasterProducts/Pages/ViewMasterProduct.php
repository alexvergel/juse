<?php

namespace App\Filament\Resources\MasterProducts\Pages;

use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Filament\Resources\ResourceNavigation;
use App\Models\MasterProduct;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMasterProduct extends ViewRecord
{
    protected static string $resource = MasterProductResource::class;

    protected string $view = 'filament.resources.master-products.pages.view-master-product';

    public function getTitle(): string
    {
        $product = $this->getRecord();

        return $product instanceof MasterProduct && filled($product->description)
            ? $product->description
            : 'Ficha de producto';
    }

    /**
     * @return array{product: MasterProduct}
     */
    protected function getViewData(): array
    {
        $product = $this->getRecord();
        abort_unless($product instanceof MasterProduct, 404);

        $product->loadMissing(
            $product->type === 'spare_part'
                ? 'usedInMasterProducts'
                : 'spareParts',
        );

        return ['product' => $product];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Regresar')
                ->color('gray')
                ->url(fn (): string => ResourceNavigation::getPreviousPageUrl(MasterProductResource::getUrl('index'))),
            EditAction::make(),
        ];
    }
}

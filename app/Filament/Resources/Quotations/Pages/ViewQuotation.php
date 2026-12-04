<?php

namespace App\Filament\Resources\Quotations\Pages;

use App\Filament\Resources\Quotations\QuotationResource;
use App\Models\Quotation;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewQuotation extends ViewRecord
{
    protected static string $resource = QuotationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadPdf')
                ->label('Descargar PDF')
                ->icon(Heroicon::ArrowDownTray)
                ->url(fn (Quotation $record): string => route('cotizacion.exports.quotations.pdf', $record))
                ->openUrlInNewTab(),
            Action::make('downloadExcel')
                ->label('Descargar Excel')
                ->icon(Heroicon::TableCells)
                ->url(fn (Quotation $record): string => route('cotizacion.exports.quotations.excel', $record))
                ->openUrlInNewTab(),
        ];
    }
}

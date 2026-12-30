<?php

namespace App\Filament\Resources\Valuations\Pages;

use App\Actions\Quotations\CreateQuotation;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Quotations\Schemas\QuotationTerms;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\User;
use App\Models\Valuation;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

class ViewValuation extends ViewRecord
{
    protected static string $resource = ValuationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createQuotation')
                ->visible(fn (Valuation $record): bool => ! $record->quotations()->exists()
                    && $record->items()->count() <= 20
                    && auth()->user()->hasCompanyPermission($record->company, 'valuations.create'))
                ->label('Crear cotización')
                ->icon(Heroicon::DocumentPlus)
                ->color('primary')
                ->modalWidth(Width::FourExtraLarge)
                ->fillForm(fn (Valuation $record): array => [
                    'issued_at' => today()->toDateString(),
                    'delivery_address' => $record->client_delivery_address,
                ])
                ->schema(QuotationTerms::fields())
                ->action(function (array $data, Valuation $record, CreateQuotation $createQuotation): void {
                    $user = Filament::auth()->user();

                    if (! $user instanceof User) {
                        abort(403);
                    }

                    $quotation = $createQuotation->handle($user, $record, $data);

                    Notification::make()
                        ->title('Cotización creada')
                        ->success()
                        ->send();

                    $this->redirect(QuotationResource::getUrl('view', ['record' => $quotation]));
                }),
            Action::make('downloadExcel')
                ->label('Exportar Excel')
                ->color('gray')
                ->icon(Heroicon::ArrowDownTray)
                ->url(fn (Valuation $record): string => route('cotizacion.exports.valuations.excel', $record))
                ->openUrlInNewTab(),
            Action::make('duplicateValuation')
                ->label('Duplicar valorización')
                ->color('gray')
                ->visible(fn (Valuation $record) => auth()->user()->hasCompanyPermission($record->company, 'valuations.create'))
                ->url(fn (Valuation $record) => ValuationResource::getUrl('create', ['duplicar' => $record->id])),
        ];
    }
}

<?php

namespace App\Filament\Resources\Quotations\Pages;

use App\Actions\Quotations\ChangeQuotationStatus;
use App\Actions\Quotations\CreateQuotation;
use App\Filament\Resources\Quotations\QuotationResource;
use App\Filament\Resources\Quotations\Schemas\QuotationTerms;
use App\Models\Quotation;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

class ViewQuotation extends ViewRecord
{
    protected static string $resource = QuotationResource::class;

    private function copyAction(bool $revision): Action
    {
        return Action::make($revision ? 'revise' : 'duplicate')
            ->label($revision ? 'Nueva versión' : 'Duplicar cotización')
            ->modalDescription($revision
                ? 'Se conservará la valorización. La nueva versión sustituirá a la anterior si sigue abierta.'
                : 'Se creará una cotización independiente con la misma valorización. Asigna un número nuevo.')
            ->visible(fn (Quotation $record) => $revision
                && auth()->user()->can('create', [Quotation::class, $record->company])
                && $record->status !== 'approved'
                && $record->series()->first()->is($record))
            ->modalWidth(Width::FourExtraLarge)
            ->schema(QuotationTerms::fields())
            ->fillForm(function (Quotation $record) use ($revision) {
                $number = '';
                if ($revision) {
                    $base = $record->series()->reorder()->oldest('version')->value('quotation_number');
                    $number = mb_substr($base, 0, 40).'-V'.($record->version + 1);
                }

                return ['issued_at' => today()->toDateString(), 'quotation_number' => $number, ...$record->only([
                    'currency', 'payment_method', 'validity_days', 'payment_due_days',
                    'delivery_term', 'delivery_address', 'request_number', 'delivery_responsible',
                ])];
            })
            ->action(function (Quotation $record, array $data, CreateQuotation $creator) use ($revision) {
                $copy = $creator->handle(auth()->user(), $record->valuation, $data, $revision ? $record : null);
                $this->redirect(QuotationResource::getUrl('view', ['record' => $copy]));
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('changeStatus')
                ->label('Cambiar estado')
                ->visible(fn (Quotation $record) => $record->transitions() && auth()->user()->can('create', [Quotation::class, $record->company]))
                ->schema([
                    Select::make('status')->label('Nuevo estado')->options(fn (Quotation $record) => $record->transitions())->live()->required(),
                    Textarea::make('note')->label('Nota o motivo de rechazo')->maxLength(1000)
                        ->required(fn (Get $get) => $get('status') === 'rejected'),
                ])
                ->action(function (Quotation $record, array $data, ChangeQuotationStatus $change) {
                    $change->handle(auth()->user(), $record, $data['status'], $data['note'] ?? null);
                    $this->redirect(QuotationResource::getUrl('view', ['record' => $record]));
                }),
            ActionGroup::make([$this->copyAction(true), $this->copyAction(false)])
                ->label('Versiones y copias')->button()->color('gray'),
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

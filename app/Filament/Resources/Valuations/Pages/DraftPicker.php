<?php

namespace App\Filament\Resources\Valuations\Pages;

use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\ValuationDraft;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;

class DraftPicker
{
    public static function make(): Action
    {
        return Action::make('drafts')
            ->label('Mis borradores')->color('gray')
            ->visible(fn () => ValuationDraft::ownedBy(auth()->user())->exists())
            ->schema([
                Select::make('draft')->label('Empresa y última modificación')->required()->searchable()
                    ->options(fn () => ValuationDraft::ownedBy(auth()->user())->with('company')->latest('updated_at')->get()
                        ->mapWithKeys(fn ($draft) => [$draft->id => $draft->company->legal_name.' · '.$draft->updated_at->format('d/m/Y H:i:s').' · '.count($draft->payload['items'] ?? []).' productos'])),
                Toggle::make('discard')->label('Descartar este borrador definitivamente')->live(),
            ])
            ->modalSubmitActionLabel('Continuar')
            ->action(function (array $data, $livewire) {
                $draft = ValuationDraft::ownedBy(auth()->user())->findOrFail($data['draft']);
                if ($data['discard'] ?? false) {
                    $draft->delete();
                    if ($livewire instanceof CreateValuation && $livewire->draftId === $draft->id) {
                        $livewire->redirect(ValuationResource::getUrl('create'));
                    }

                    return;
                }
                $livewire->redirect(ValuationResource::getUrl('create', ['borrador' => $draft->id]));
            });
    }
}

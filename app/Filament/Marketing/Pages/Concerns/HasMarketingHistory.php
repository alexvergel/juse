<?php

namespace App\Filament\Marketing\Pages\Concerns;

use App\Actions\SaveMarketingLinks;
use App\Models\MarketingLinkChange;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

trait HasMarketingHistory
{
    public int $historyPage = 1;

    #[Locked]
    public array $restorePreview = [];

    public function linkHistoryAction(): Action
    {
        return Action::make('linkHistory')
            ->modalHeading('Historial de cambios')
            ->modalWidth(Width::ThreeExtraLarge)
            ->stickyModalHeader()
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cerrar')
            ->mountUsing(function (array $arguments): void {
                $this->resolveTarget($arguments, ['marketing.history']);
                $this->historyPage = 1;
            })
            ->modalContent(function (array $arguments): View {
                $record = $this->resolveTarget($arguments, ['marketing.history']);
                $changes = MarketingLinkChange::forTarget($record)->with('author')
                    ->latest('id')->simplePaginate(10, ['*'], 'history', max(1, $this->historyPage));

                return view('filament.marketing.pages.link-history', [
                    'record' => $record,
                    'type' => static::TARGET,
                    'changes' => $changes,
                    'fields' => $this->linkFields() + ['notes' => 'Observaciones'],
                    'canRestore' => $this->editableQuery()->whereKey($record->getKey())->exists(),
                ]);
            });
    }

    public function restoreLinkAction(): Action
    {
        return Action::make('restoreLink')
            ->modalHeading('Restaurar enlace')
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel('Confirmar restauración')
            ->mountUsing(function (array $arguments): void {
                [$record, $entry] = $this->restoreSource($arguments);
                $this->restorePreview = [
                    'id' => $entry->id,
                    'name' => $record->legal_name,
                    'label' => $this->linkFields()[$entry->field],
                    'current' => $record->marketingAssetLinks?->getAttribute($entry->field),
                    'previous' => $entry->previous_value,
                ];
            })
            ->modalContent(fn (): View => view('filament.marketing.pages.restore-link', $this->restorePreview))
            ->action(function (array $arguments, SaveMarketingLinks $save): void {
                [$record, $entry] = $this->restoreSource($arguments);
                abort_unless(($this->restorePreview['id'] ?? null) === $entry->id, 403);

                try {
                    $save->handle($record, Filament::auth()->user(),
                        [$entry->field => $this->restorePreview['current']],
                        [$entry->field => $entry->previous_value],
                        false, $entry->id);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title('No se pudo restaurar el enlace')
                        ->body(collect($exception->errors())->flatten()->first())->send();

                    return;
                }

                Notification::make()->success()->title('Enlace restaurado')->send();
            });
    }

    private function restoreSource(array $arguments): array
    {
        $record = $this->resolveTarget($arguments, ['marketing.history']);
        abort_unless($this->editableQuery()->whereKey($record->getKey())->exists(), 403);
        $entry = MarketingLinkChange::forTarget($record)
            ->whereIn('field', array_keys($this->linkFields()))
            ->whereNotNull('previous_value')
            ->findOrFail((int) ($arguments['change'] ?? 0));
        abort_if(blank($entry->previous_value), 422);

        return [$record, $entry];
    }
}

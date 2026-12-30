<?php

namespace App\Filament\Marketing\Pages\Concerns;

use App\Actions\AddMarketingComment;
use App\Models\Company;
use App\Models\MarketingLinkChange;
use App\Models\MasterClient;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

trait HasMarketingComments
{
    #[Locked]
    public ?int $commentTarget = null;

    public string $commentField = '';

    public string $commentBody = '';

    public array $replyBodies = [];

    public bool $showResolved = false;

    public int $threadPage = 1;

    public function addCommentAction(): Action
    {
        return Action::make('addComment')
            ->slideOver()
            ->modalWidth(Width::Large)
            ->modalHeading('Comentarios')
            ->modalDescription(fn (): string => $this->editingName)
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->closeModalByClickingAway(false)
            ->mountUsing(function (array $arguments): void {
                $record = $this->resolveTarget($arguments, ['marketing.history']);
                $this->reset('commentField', 'commentBody', 'replyBodies', 'showResolved', 'threadPage');
                $this->resetValidation();
                $this->commentTarget = $record->getKey();
                $this->editingName = ($record instanceof Company ? 'Empresa' : 'Cliente').' · '.$record->legal_name;
                $field = $arguments['prefill_field'] ?? '';
                if (is_string($field) && isset($this->linkFields()[$field])) {
                    $this->commentField = $field;
                }
            })
            ->modalContent(function (): View {
                $record = $this->commentRecord();
                $fields = $this->linkFields();
                $query = MarketingLinkChange::forTarget($record)->threads();
                if (isset($fields[$this->commentField])) {
                    $query->where('field', $this->commentField);
                }

                $open = (clone $query)->whereNull('resolved_at')->count();
                $resolved = (clone $query)->whereNotNull('resolved_at')->count();
                $count = $this->showResolved ? $resolved : $open;
                $page = max(1, min($this->threadPage, (int) ceil($count / 8)));
                if ($this->showResolved) {
                    $query->whereNotNull('resolved_at')->latest('resolved_at');
                } else {
                    $query->whereNull('resolved_at');
                }

                $threads = $query->with(['author', 'resolvedBy', 'replies.author'])
                    ->latest('id')->forPage($page, 8)->get();

                return view('filament.marketing.pages.comments', compact('fields', 'threads', 'open', 'resolved', 'page', 'count'));
            });
    }

    private function commentRecord(): Company|MasterClient
    {
        $action = $this->getMountedAction();
        abort_unless($action?->getName() === 'addComment', 403);
        $arguments = $action->getArguments();
        abort_unless((int) ($arguments['id'] ?? 0) === $this->commentTarget, 403);

        return $this->resolveTarget($arguments, ['marketing.history']);
    }

    public function updatedCommentField(): void
    {
        $this->threadPage = 1;
        $this->resetValidation('commentField');
    }

    public function updatedShowResolved(): void
    {
        $this->threadPage = 1;
    }

    public function publishComment(AddMarketingComment $comments): void
    {
        $record = $this->commentRecord();
        $this->resetValidation(['commentField', 'commentBody']);
        if (! isset($this->linkFields()[$this->commentField])) {
            $this->addError('commentField', 'Selecciona el recurso que quieres comentar.');

            return;
        }

        try {
            $comments->handle($record, Filament::auth()->user(), $this->commentField, $this->commentBody);
        } catch (ValidationException $error) {
            $this->addError('commentBody', $error->getMessage());

            return;
        }

        $this->reset('commentBody', 'threadPage', 'showResolved');
    }

    public function postReply(int $id, AddMarketingComment $comments): void
    {
        $record = $this->commentRecord();
        $this->resetValidation("replyBodies.$id");
        $body = $this->replyBodies[$id] ?? '';
        try {
            $comments->reply($record, Filament::auth()->user(), $id, is_string($body) ? $body : '');
        } catch (ValidationException $error) {
            $this->addError("replyBodies.$id", $error->getMessage());
            if (MarketingLinkChange::forTarget($record)->threads()->whereKey($id)->whereNotNull('resolved_at')->exists()) {
                Notification::make()->warning()->title($error->getMessage())->send();
            }

            return;
        }

        unset($this->replyBodies[$id]);
        $this->dispatch('marketing-replied', id: $id);
    }

    public function setCommentResolved(int $id, bool $resolved): void
    {
        $record = $this->commentRecord();
        $thread = MarketingLinkChange::forTarget($record)->threads()->findOrFail($id);
        // Si dos personas resuelven a la vez, conservar el autor de la primera resolución.
        $query = MarketingLinkChange::whereKey($thread);
        $changed = $resolved
            ? $query->whereNull('resolved_at')->update(['resolved_at' => now(), 'resolved_by' => Filament::auth()->id()])
            : $query->whereNotNull('resolved_at')->update(['resolved_at' => null, 'resolved_by' => null]);

        if ($changed) {
            Notification::make()->success()->title($resolved ? 'Comentario resuelto' : 'Comentario reabierto')->send();
        }
    }
}

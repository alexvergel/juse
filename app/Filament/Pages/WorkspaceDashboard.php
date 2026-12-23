<?php

namespace App\Filament\Pages;

use App\Models\Company;
use App\Models\Quotation;
use App\Models\WorkspaceRecord as Record;
use App\Services\WorkspaceAutomation;
use App\Services\WorkspaceHealth;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

abstract class WorkspaceDashboard extends Dashboard
{
    use WithPagination;

    protected const PANEL = '';

    protected const TABS = [];

    #[Locked]
    public ?int $companyId = null;

    #[Locked]
    public string $kind;

    #[Locked]
    public ?int $editingRevision = null;

    #[Locked]
    public array $health = [];

    public string $search = '';

    public string $stage = '';

    public string $segment = '';

    public bool $onlyDue = false;

    public bool $onlyMine = false;

    public function mount(): void
    {
        $this->kind = array_key_first(static::TABS);
        $this->companyId = $this->companies()->value('id');
    }

    private function companies(): Builder
    {
        abort_unless(static::canAccess(), 403);

        return auth()->user()->workspaceCompanies(static::PANEL)->orderBy('legal_name');
    }

    private function company(): Company
    {
        return $this->companies()->findOrFail($this->companyId);
    }

    private function rows(): Builder
    {
        return Record::where('company_id', $this->company()->id)->where('kind', $this->kind);
    }

    private function allowed(string $action): bool
    {
        return $this->companyId && auth()->user()->canOperateWorkspace(static::PANEL, $this->companyId, $this->kind.'.'.$action);
    }

    public function runChecks(): void
    {
        $company = $this->company();
        $kinds = array_filter(array_keys(static::TABS), fn ($kind) => auth()->user()->canOperateWorkspace(static::PANEL, $company->id, $kind.'.update'));
        if ($kinds) {
            app(WorkspaceAutomation::class)->run($company->id, array_values($kinds));
        }
        if (static::PANEL === 'sistemas') {
            $this->health = app(WorkspaceHealth::class)->check(auth()->user()->hasRole('super_admin'));
            $this->health['Consulta'] = now()->format('d/m/Y H:i');
        }
        Notification::make()->title('Seguimiento actualizado')->success()->send();
    }

    public function selectCompany(int $id): void
    {
        $this->health = [];
        $this->companyId = $this->companies()->findOrFail($id)->id;
        $this->resetFilters();
    }

    public function openTab(string $kind): void
    {
        abort_unless(isset(static::TABS[$kind]), 404);
        $this->kind = $kind;
        $this->resetFilters();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'stage', 'segment', 'onlyDue', 'onlyMine');
        $this->resetPage();
    }

    public function updated(string $key): void
    {
        if (in_array($key, ['search', 'stage', 'segment', 'onlyDue', 'onlyMine'], true)) {
            $this->resetPage();
        }
    }

    private function item(array $arguments): ?Record
    {
        return isset($arguments['id']) ? $this->rows()->findOrFail((int) $arguments['id']) : null;
    }

    public function manageAction(): Action
    {
        return Action::make('manage')
            ->authorize(fn (array $arguments) => $this->allowed(isset($arguments['id']) ? 'update' : 'create'))
            ->modalHeading(fn (array $arguments) => isset($arguments['id']) ? 'Actualizar · '.static::TABS[$this->kind] : Record::CREATE[$this->kind])
            ->modalDescription(fn () => $this->company()->legal_name)
            ->modalSubmitActionLabel('Guardar')
            ->schema(fn (array $arguments) => WorkspaceForm::fields($this->company(), $this->kind, $this->item($arguments)))
            ->fillForm(function (array $arguments) {
                $item = $this->item($arguments);
                $this->editingRevision = $item?->revision;

                if ($item) {
                    $values = $item->getAttributes();
                    if ($this->kind === 'lead') {
                        $company = $this->company();
                        if (! auth()->user()->hasCompanyPermission($company, 'valuations.view')) {
                            unset($values['quotation_id']);
                        }
                        if (! auth()->user()->hasCompanyPermission($company, 'clients.view')) {
                            unset($values['company_client_id']);
                        }
                    }

                    return $values;
                }

                return [
                    'status' => array_key_first(Record::STATES[$this->kind]),
                    'priority' => 'normal', 'owner_id' => $this->kind === 'asset' ? null : auth()->id(),
                ];
            })
            ->action(function (array $arguments, array $data) {
                DB::transaction(function () use ($arguments, $data) {
                    $company = $this->company();
                    abort_unless($this->allowed(isset($arguments['id']) ? 'update' : 'create'), 403);
                    $row = isset($arguments['id']) ? $this->rows()->lockForUpdate()->findOrFail((int) $arguments['id']) : new Record;
                    if ($row->exists && $this->editingRevision !== $row->revision) {
                        throw ValidationException::withMessages(['mountedActions.0.data.title' => 'El registro cambió. Cierra esta ventana y vuelve a abrirlo.']);
                    }

                    $note = $data['note'] ?? null;
                    unset($data['note']);
                    if ($this->kind === 'asset' && in_array($data['status'], ['retired', 'available'], true)) {
                        $data['owner_id'] = null;
                    }
                    $new = ! $row->exists;
                    $row->fill($data);
                    $row->company_id = $company->id;
                    $row->kind = $this->kind;
                    $row->revision = $new ? 1 : $row->revision + 1;
                    $row->save();
                    $event = ($new ? 'Registro creado' : 'Actualización').' · '.Record::STATES[$this->kind][$row->status];
                    if ($row->wasChanged('owner_id') || ($new && $row->owner_id)) {
                        $event .= ' · '.($row->owner?->name ?? 'Sin asignar');
                    }
                    $row->logEvent($event, auth()->user(), $note);
                    app(WorkspaceAutomation::class)->process($row);
                });
                $this->resetPage();
                Notification::make()->title('Cambios guardados')->success()->send();
            });
    }

    public function historyAction(): Action
    {
        return Action::make('history')
            ->modalHeading(fn (array $arguments) => $this->item($arguments)?->title)
            ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
            ->modalContent(function (array $arguments) {
                $item = $this->item($arguments);
                abort_unless($item, 404);
                $client = $quote = null;
                if ($item->company_client_id && auth()->user()->hasCompanyPermission($this->company(), 'clients.view')) {
                    $client = $this->company()->clients()->find($item->company_client_id)?->masterClient?->legal_name;
                }
                if ($item->quotation_id) {
                    $quote = Quotation::visibleTo(auth()->user())->where('company_id', $this->companyId)->find($item->quotation_id);
                }

                return view('filament.components.workspace-history', compact('item', 'client', 'quote'));
            });
    }

    protected function getViewData(): array
    {
        $companies = $this->companies()->pluck('legal_name', 'id');
        $tabs = static::TABS;
        $marketing = static::PANEL === 'marketing';
        if (! $companies->has($this->companyId)) {
            return compact('companies', 'tabs', 'marketing') + ['available' => false];
        }

        $all = Record::where('company_id', $this->companyId)->whereIn('kind', array_keys($tabs));
        $counts = (clone $all)->selectRaw('kind, count(*) as total')->groupBy('kind')->pluck('total', 'kind');
        $base = (clone $all)->where('kind', $this->kind);
        $states = Record::STATES[$this->kind];
        $breakdown = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $segments = $marketing ? (clone $base)->whereNotNull('segment')->distinct()->orderBy('segment')->pluck('segment') : [];
        $due = (clone $base)->due()->count();
        $open = (clone $base)->whereNotIn('status', Record::COMPLETE);
        $summary = match ($this->kind) {
            'lead' => ['Valor en curso', 'S/ '.number_format($open->sum('amount'), 2)],
            'campaign' => ['Presupuesto en curso', 'S/ '.number_format($open->sum('amount'), 2)],
            'ticket' => ['Urgentes sin resolver', $open->where('priority', 'urgent')->count()],
            'asset' => ['Asignados', $breakdown['assigned'] ?? 0],
            'license' => ['Vencidas', $breakdown['expired'] ?? 0],
            'service' => ['Con incidencias', $open->whereIn('status', ['down', 'degraded'])->count()],
            'backup' => ['Fallidos', $breakdown['failed'] ?? 0],
        };
        $records = $base->with(['owner', 'related'])->withCount('entries')
            ->when($this->stage !== '', fn ($q) => $q->where('status', $this->stage))
            ->when($this->segment !== '', fn ($q) => $q->where('segment', $this->segment))
            ->when($this->onlyMine, fn ($q) => $q->where('owner_id', auth()->id()))
            ->when($this->onlyDue, fn ($q) => $q->due())
            ->when(trim($this->search) !== '', function ($q) {
                $like = '%'.trim($this->search).'%';
                $q->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('contact', 'like', $like)
                    ->orWhere('code', 'like', $like)->orWhere('id', (int) ltrim($this->search, '#'))
                    ->orWhereHas('owner', fn ($q) => $q->where('first_names', 'like', $like)->orWhere('paternal_surname', 'like', $like))
                    ->orWhereHas('related', fn ($q) => $q->where('title', 'like', $like)));
            })
            ->orderByRaw("case when status in ('resolved','closed','cancelled','retired','won','lost','finished') then 1 else 0 end")
            ->orderByRaw("case when priority = 'urgent' and status not in ('closed','resolved') then 0 else 1 end")
            ->orderByRaw('case when due_on is null then 1 else 0 end')->orderBy('due_on')->latest('id')->paginate(10);

        return compact('companies', 'tabs', 'marketing', 'counts', 'states', 'breakdown', 'segments', 'due', 'summary', 'records') + ['available' => true, 'canAdd' => $this->allowed('create'), 'canEdit' => $this->allowed('update'), 'canRefresh' => ! $marketing || auth()->user()->canOperateWorkspace(static::PANEL, $this->companyId, 'campaign.update')];
    }
}

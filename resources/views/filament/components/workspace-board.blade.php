@php
    use App\Models\WorkspaceRecord;
@endphp
<div @class(['jn-board', 'jn-board--systems' => ! $marketing])>
    @if (! $available)
        <x-filament::section>
            <h2 class="font-semibold">Sin empresa asignada</h2>
            <p>Solicita a Administración que asigne una empresa activa al área de tu rol de {{ $marketing ? 'Marketing' : 'Sistemas' }}.</p>
        </x-filament::section>
    @else
        <div class="jn-toolbar">
            <label class="jn-field">Empresa
                <select wire:change="selectCompany($event.target.value)" wire:loading.attr="disabled">
                    @foreach ($companies as $id => $name)
                        <option value="{{ $id }}" @selected($companyId === $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <div class="jn-actions">
                @if ($canRefresh)<x-filament::button color="gray" wire:click="runChecks" wire:loading.attr="disabled">{{ $marketing ? 'Actualizar campañas' : 'Comprobar sistemas' }}</x-filament::button>@endif
                @if ($canAdd)<x-filament::button icon="heroicon-m-plus" wire:click="mountAction('manage')" wire:loading.attr="disabled">{{ WorkspaceRecord::CREATE[$kind] }}</x-filament::button>@endif
            </div>
        </div>
        @if (! $marketing && $health)
            <div class="jn-health" role="status">
                @foreach ($health as $label => $result)
                    <div><small>{{ $label }}</small><strong>{{ $result }}</strong></div>
                @endforeach
            </div>
        @endif
        <nav aria-label="Secciones" class="jn-tabs">
            @foreach ($tabs as $id => $label)
                <button type="button" wire:click="openTab('{{ $id }}')" aria-pressed="{{ $kind === $id ? 'true' : 'false' }}">
                    {{ $label }} <span>{{ $counts[$id] ?? 0 }}</span>
                </button>
            @endforeach
        </nav>
        <div class="jn-metrics">
            <div><span>{{ $summary[0] }}</span><strong>{{ $summary[1] }}</strong></div>
            <button type="button" wire:click="$toggle('onlyDue')" aria-pressed="{{ $onlyDue ? 'true' : 'false' }}">
                <span>{{ $kind === 'lead' ? 'Contactos pendientes' : 'Hoy o vencidos' }}</span>
                <strong>{{ $due }}</strong>
                <small>{{ $onlyDue ? 'Quitar filtro' : 'Filtrar por fecha' }} →</small>
            </button>
            <div class="jn-stages">
                <span>{{ $kind === 'lead' ? 'Embudo comercial' : 'Distribución por estado' }}</span>
                <div>
                    @foreach ($states as $id => $label)
                        <button type="button" wire:click="$set('stage', '{{ $stage === $id ? '' : $id }}')" aria-pressed="{{ $stage === $id ? 'true' : 'false' }}">
                            <b>{{ $breakdown[$id] ?? 0 }}</b> {{ $label }}
                            <i aria-hidden="true" style="--part: {{ 100 * ($breakdown[$id] ?? 0) / max(1, $counts[$kind] ?? 0) }}%"></i>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
        <section class="jn-list" wire:key="list-{{ $companyId }}-{{ $kind }}">
            <div class="jn-filters">
                <label class="jn-search"><span class="sr-only">Buscar en {{ $tabs[$kind] }}</span>
                    <input type="search" placeholder="{{ $marketing ? 'Buscar negocio, contacto o campaña' : 'Buscar por nombre, código o empleado' }}" wire:model.live.debounce.350ms="search" maxlength="180">
                </label>
                @if (count($segments))
                    <select aria-label="Segmento" wire:model.live="segment">
                        <option value="">Todos los segmentos</option>
                        @foreach ($segments as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                @endif
                <label><input type="checkbox" wire:model.live="onlyMine"> A mi cargo</label>
                @if ($search !== '' || $stage || $segment !== '' || $onlyMine || $onlyDue)
                    <button type="button" class="jn-link" wire:click="resetFilters">Limpiar filtros</button>
                @endif
                <small aria-live="polite">{{ $records->total() }} {{ $records->total() === 1 ? 'registro' : 'registros' }}</small>
            </div>
            @forelse ($records as $row)
                @php
                    $late = $row->due_on?->lte(today()) && ! in_array($row->status, WorkspaceRecord::COMPLETE, true);
                @endphp
                <article class="jn-row" wire:key="row-{{ $row->id }}">
                    <div>
                        <button type="button" class="jn-name" wire:click="mountAction('history', { id: {{ $row->id }} })">
                            @if ($kind === 'ticket') #{{ $row->id }} · @endif{{ $row->title }}
                        </button>
                        <small>{{ collect([$kind === 'ticket' ? null : $row->code, $row->contact, $row->segment, $row->related?->title])->filter()->join(' · ') }}</small>
                        @if ($row->amount !== null)<small>S/ {{ number_format($row->amount, 2) }}</small>@endif
                    </div>
                    <div>
                        <span @class(['jn-pill', 'jn-warning' => in_array($row->status, ['down','degraded','failed','lost','expired'], true)])>{{ $states[$row->status] }}</span>
                        @if ($row->priority)<small @class(['jn-warning' => $row->priority === 'urgent'])>Prioridad {{ mb_strtolower(WorkspaceRecord::PRIORITIES[$row->priority]) }}</small>@endif
                    </div>
                    <div>
                        <span>{{ $row->owner?->name ?? 'Sin asignar' }}</span>
                        @if ($row->due_on)<small @class(['jn-warning' => $late])>{{ WorkspaceRecord::DATES[$kind] }} · {{ $row->due_on->format('d/m/Y') }}</small>@endif
                    </div>
                    <div class="jn-actions">
                        <button type="button" class="jn-link" wire:click="mountAction('history', { id: {{ $row->id }} })">Historial ({{ $row->entries_count }})</button>
                        @if ($canEdit)<x-filament::button color="gray" size="sm" wire:click="mountAction('manage', { id: {{ $row->id }} })">Actualizar</x-filament::button>@endif
                    </div>
                </article>
            @empty
                <div class="jn-empty">
                    @if ($counts[$kind] ?? 0)
                        <h3>Sin coincidencias</h3>
                        <button class="jn-link" type="button" wire:click="resetFilters">Mostrar todos los registros</button>
                    @else
                        <x-filament::icon :icon="$marketing ? 'heroicon-o-megaphone' : 'heroicon-o-computer-desktop'" class="size-8"/>
                        <h3>{{ $tabs[$kind] }} · {{ $companies[$companyId] }}</h3>
                        <p>{{ match ($kind) {
                            'lead' => 'Registra un prospecto y programa el próximo contacto.',
                            'campaign' => 'Define un público, un presupuesto y las fechas de tu campaña.',
                            'ticket' => 'Registra una incidencia, asigna un responsable y define su prioridad.',
                            'asset' => 'Asigna equipos a empleados y programa el mantenimiento preventivo.',
                            'license' => 'Registra las licencias para anticipar renovaciones.',
                            'service' => 'Registra el estado observado. Las interrupciones generan tickets urgentes.',
                            'backup' => 'Anota la última copia y programa su próxima verificación.',
                        } }}</p>
                    @endif
                </div>
            @endforelse
            @if ($records->hasPages())<div class="jn-pagination">{{ $records->links() }}</div>@endif
        </section>
        @if (in_array($kind, ['service','backup'], true))
            <p class="jn-hint">El equipo de Sistemas registra las verificaciones manualmente.
                @if ($kind === 'backup' && auth()->user()->hasRole('super_admin'))
                    <a class="jn-link" href="{{ \App\Filament\Pages\BackupManager::getUrl(panel: 'administracion') }}">Copias de seguridad de JUNOVA →</a>
                @endif
            </p>
        @endif
    @endif
</div>

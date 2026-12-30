<x-filament-panels::page>
    <div class="jn-board mk-directory">
        <section class="jn-list" aria-label="Recursos de {{ $mode }}">
            @if ($targetId !== null)
                <div class="jn-filters">
                    <a class="jn-link" wire:navigate href="{{ \App\Filament\Marketing\Pages\MarketingDashboard::getUrl() }}">← Resumen</a>
                    <strong>Ficha seleccionada</strong>
                    <button type="button" class="jn-link" wire:click="clearOverviewFilter">Quitar filtro</button>
                </div>
            @else
                <div class="mk-tools">
                    <div class="mk-controls">
                        <label class="mk-query">
                            <span>Buscar {{ $mode }}</span>
                            <input type="search" placeholder="{{ $mode === 'empresas' ? 'Razón social, RUC o código' : 'Razón social o RUC' }}"
                                   wire:model.live.debounce.300ms="search" maxlength="180">
                        </label>
                        <label>
                            <span>Recurso</span>
                            <select wire:model.live="resourceType">
                                <option value="">Todos</option>
                                @foreach ($fields as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>Estado</span>
                            <select wire:model.live="linkStatus" wire:key="status-{{ $resource ?? 'all' }}">
                                @if (! $resource)
                                    <option value="">Todos</option>
                                @endif
                                <option value="con">{{ $resource ? 'Disponible' : 'Con enlaces' }}</option>
                                <option value="sin">{{ $resource ? 'Pendiente' : 'Sin enlaces' }}</option>
                            </select>
                        </label>
                        <label>
                            <span>Ordenar por</span>
                            <select wire:model.live="sortBy">
                                <option value="alta">Más recientes primero</option>
                                <option value="nombre">Nombre A–Z</option>
                                <option value="inverso">Nombre Z–A</option>
                                <option value="reciente">Última edición</option>
                            </select>
                        </label>
                        <label>
                            <span>Por página</span>
                            <select wire:model.live="perPage">
                                @foreach ([15, 30, 50] as $size)
                                    <option value="{{ $size }}">{{ $size }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <div class="mk-info">
                        <label><input type="checkbox" wire:model.live="recentOnly"> Últimos 7 días</label>
                        @if ($filtered || $sortBy !== 'alta')
                            <button type="button" class="jn-link" wire:click="clearOverviewFilter">Limpiar filtros</button>
                            <a class="jn-link" wire:navigate href="{{ \App\Filament\Marketing\Pages\MarketingDashboard::getUrl() }}">← Resumen</a>
                        @endif
                        <small aria-live="polite">{{ $records->total() }} {{ $records->total() === 1 ? 'registro' : 'registros' }}</small>
                    </div>
                </div>
            @endif
            <div wire:loading.delay wire:target="search,resourceType,linkStatus,sortBy,recentOnly,perPage,clearOverviewFilter" class="mk-loader" role="status">
                <span class="sr-only">Cargando registros</span>
                @for ($i = 0; $i < 4; $i++)
                    <div><span></span><span></span><span></span></div>
                @endfor
            </div>
            <div wire:loading.delay.remove wire:target="search,resourceType,linkStatus,sortBy,recentOnly,perPage,clearOverviewFilter">
                @forelse ($records as $record)
                    @php
                        $assets = $record->marketingAssetLinks;
                        $links = $assets?->filledLinks($fields) ?? [];
                        if (isset($links[$resource])) {
                            $links = [$resource => $links[$resource]] + $links;
                        }
                        $code = $mode === 'empresas' ? $record->company_code : null;
                        $id = $targetType.'-'.$record->id;
                        $canComment = in_array($record->id, $editableIds, true);
                        $pending = $openComments->get($record->id, collect())->pluck('pending', 'field');
                    @endphp
                    <article class="mk-entry" wire:key="marketing-{{ $id }}" x-data="{
                        expanded: false, copied: '', manual: '', timer: null,
                        async copy(button) {
                            const url = button.previousElementSibling.getAttribute('href')
                            this.manual = ''
                            clearTimeout(this.timer)
                            this.copied = ''
                            try {
                                await navigator.clipboard.writeText(url)
                                this.copied = button.dataset.field
                                this.timer = setTimeout(() => this.copied = '', 2200)
                            } catch {
                                this.manual = url
                                this.$nextTick(() => { this.$refs.address.focus(); this.$refs.address.select() })
                            }
                        }
                    }">
                        <div class="mk-entity">
                            <span class="mk-logo" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr($record->legal_name, 0, 1)) }}
                                @if ($record->logo_path)
                                    <img loading="lazy" alt="" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->logo_path) }}" x-on:error="$el.hidden = true">
                                @endif
                            </span>
                            <div>
                                <h3>{{ $record->legal_name }}</h3>
                                <small>{{ collect([$code, $record->tax_id ? 'RUC '.$record->tax_id : null])->filter()->join(' · ') }}</small>
                            </div>
                        </div>
                        <div class="mk-assets">
                            @if ($links)
                                <div class="mk-meta">
                                    <b>{{ count($links) }} {{ count($links) === 1 ? 'recurso' : 'recursos' }}</b>
                                    @if ($resource && ! isset($links[$resource]))
                                        <span>Falta {{ $fields[$resource] }}</span>
                                    @endif
                                </div>
                                <div class="mk-chips" id="links-{{ $id }}">
                                    @foreach ($links as $field => $item)
                                        <div wire:key="asset-{{ $id }}-{{ $field }}-{{ $loop->index }}" class="mk-chip-wrap" @if ($loop->index >= 4) x-show="expanded" x-cloak @endif>
                                            <div class="mk-chip">
                                                <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" title="Abrir {{ $item['label'] }}">
                                                    {{ $item['label'] }}
                                                    <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" />
                                                </a>
                                                <button type="button" data-field="{{ $field }}" x-on:click="copy($el)"
                                                    aria-label="Copiar enlace de {{ $item['label'] }} · {{ $record->legal_name }}" title="Copiar enlace">
                                                    <span x-show="copied !== '{{ $field }}'"><x-filament::icon icon="heroicon-o-square-2-stack" /></span>
                                                    <span x-cloak x-show="copied === '{{ $field }}'"><x-filament::icon icon="heroicon-m-check" /><span class="mk-copied">Copiado</span></span>
                                                </button>
                                                @if ($canComment)
                                                    <button type="button" class="mk-chip-comment-btn"
                                                        wire:click="mountAction('addComment', { type: '{{ $targetType }}', id: {{ $record->id }}, prefill_field: '{{ $field }}' })"
                                                        title="Comentarios de {{ $item['label'] }}"
                                                        aria-label="Comentarios de {{ $item['label'] }}">
                                                        <x-filament::icon icon="heroicon-o-chat-bubble-left-ellipsis" />
                                                        @if (isset($pending[$field]))
                                                            <span class="mk-chip-comment-count" aria-label="{{ $pending[$field] }} pendientes">{{ $pending[$field] }}</span>
                                                        @endif
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                    @if (count($links) > 4)
                                        <button type="button" class="mk-more" x-on:click="expanded = !expanded" x-bind:aria-expanded="expanded"
                                            aria-controls="links-{{ $id }}" x-text="expanded ? 'Ver menos' : '+{{ count($links) - 4 }} más'">+{{ count($links) - 4 }} más</button>
                                    @endif
                                </div>
                                <span role="status" class="sr-only" x-text="copied ? 'Enlace copiado' : ''"></span>
                                <div x-cloak x-show="manual" class="mk-manual">
                                    <label>Selecciona y copia el enlace
                                        <input readonly x-ref="address" x-bind:value="manual" x-on:click="$el.select()">
                                    </label>
                                    <button type="button" class="jn-link" x-on:click="manual = ''">Cerrar</button>
                                </div>
                            @else
                                <span class="mk-missing">Sin enlaces</span>
                            @endif
                            @if ($assets?->updated_at)
                                <small class="mk-author">{{ $assets->updatedBy?->name ?? 'Sistema' }} · <time datetime="{{ $assets->updated_at->toAtomString() }}">{{ $assets->updated_at->format('d/m/Y H:i') }}</time></small>
                            @endif
                            @if (filled($assets?->notes))
                                <details class="mk-notes">
                                    <summary>Observaciones</summary>
                                    <p>{{ $assets->notes }}</p>
                                </details>
                            @endif
                        </div>
                        <div class="jn-actions mk-entry-actions">
                            @if (in_array($record->id, $editableIds, true))
                                <x-filament::button
                                    color="gray"
                                    size="sm"
                                    icon="heroicon-o-swatch"
                                    wire:click="mountAction('visualIdentity', { type: '{{ $targetType }}', id: {{ $record->id }} })"
                                >
                                    {{ $targetType === 'client' ? 'Logotipo' : 'Identidad visual' }}
                                </x-filament::button>
                                <x-filament::button
                                    color="gray"
                                    size="sm"
                                    icon="heroicon-o-pencil-square"
                                    wire:click="mountAction('editLinks', { type: '{{ $targetType }}', id: {{ $record->id }} })"
                                >
                                    {{ $links !== [] ? 'Editar enlaces' : 'Agregar enlaces' }}
                                </x-filament::button>
                            @else
                                <small>Solo lectura</small>
                            @endif
                            @if ($canComment)
                                <button type="button" class="mk-history-btn" wire:click="mountAction('addComment', { type: '{{ $targetType }}', id: {{ $record->id }} })">
                                    <x-filament::icon icon="heroicon-o-chat-bubble-left-ellipsis" class="size-4" /> Comentarios
                                    @if ($pending->sum())
                                        <span class="mk-thread-total" aria-label="{{ $pending->sum() }} pendientes">{{ $pending->sum() }}</span>
                                    @endif
                                </button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="jn-empty">
                        <x-filament::icon icon="heroicon-o-link" class="size-8" />
                        <h3>{{ $filtered ? 'Sin coincidencias' : ($mode === 'empresas' ? 'Sin empresas disponibles' : 'Sin clientes disponibles') }}</h3>
                        <p>
                            @if (trim($search) !== '')
                                No encontramos registros que coincidan con «{{ trim($search) }}».
                            @elseif ($filtered)
                                No hay registros disponibles con estos filtros.
                            @else
                                {{ $mode === 'clientes' ? 'No hay clientes asociados a las empresas disponibles para tu usuario.' : 'No hay empresas activas disponibles para tu usuario.' }}
                            @endif
                        </p>
                    </div>
                @endforelse
                @if ($records->hasPages())
                    <x-filament::pagination class="jn-pagination" :paginator="$records" current-page-option-property="perPage" />
                @endif
            </div>
        </section>
    </div>
</x-filament-panels::page>

<x-filament-panels::page>
    <div class="jn-board mk-overview">
        <div class="mk-stats">
            @foreach ($groups as $group)
                <a wire:navigate href="{{ $group['withUrl'] }}" class="jn-list mk-stat mk-coverage">
                    <span class="mk-title">
                        <x-filament::icon :icon="$group['icon']" />
                        {{ $group['label'] }} con enlaces
                        <x-filament::icon icon="heroicon-m-arrow-up-right" />
                    </span>
                    <strong>{{ number_format($group['covered']) }} / {{ number_format($group['total']) }}</strong>
                    <span class="mk-meter">
                        <progress aria-label="{{ $group['label'] }} con enlaces" max="100" value="{{ $group['percent'] }}"></progress>
                        {{ $group['total'] ? $group['percent'].'%' : '—' }}
                    </span>
                </a>
            @endforeach
            @foreach (['resources' => ['Recursos registrados', $resourceCount, 'heroicon-o-link'], 'pending' => ['Fichas sin enlaces', $pendingCount, 'heroicon-o-clock']] as $key => [$title, $total, $icon])
                <section class="jn-list mk-stat mk-{{ $key }}" aria-label="{{ $title }}">
                    <h2 class="mk-title"><x-filament::icon :icon="$icon" />{{ $title }}</h2>
                    <strong>{{ number_format($total) }}</strong>
                    <div class="mk-split">
                        @foreach ($groups as $group)
                            <a wire:navigate href="{{ $group[$key === 'pending' ? 'withoutUrl' : 'withUrl'] }}"
                               aria-label="{{ $group['label'] }} · {{ $title }} · {{ $group[$key] }}">
                                {{ $group['label'] }} <b>{{ number_format($group[$key]) }}</b>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <div class="mk-columns">
            <section class="jn-list">
                <h2 class="mk-heading"><x-filament::icon icon="heroicon-o-clock" />Actividad reciente</h2>
                @forelse ($recentUpdates as $item)
                    @php
                        $group = $groups[$item->linkable_type];
                        $changes = collect($item->changed_fields)->map(fn ($field) => $group['fields'][$field] ?? null)->filter();
                        $type = $item->linkable_type === \App\Models\Company::class ? 'Empresa' : 'Cliente';
                    @endphp
                    <a class="mk-row" wire:navigate href="{{ $group['page']::getUrl(['ficha' => $item->linkable_id]) }}">
                        <span class="mk-symbol" title="{{ $type }}"><x-filament::icon :icon="$group['icon']" /></span>
                        <span class="mk-detail">
                            <strong><span class="sr-only">{{ $type }} · </span>{{ $item->linkable?->legal_name ?? $type }}</strong>
                            <span>{{ $changes->isEmpty() ? 'Ficha actualizada' : 'Cambios en '.$changes->take(2)->join($changes->count() > 2 ? ', ' : ' y ') }}{{ $changes->count() > 2 ? ' y '.($changes->count() - 2).' más' : '' }}</span>
                            <small>{{ $item->updatedBy?->name ?? 'Sistema' }}</small>
                        </span>
                        <time datetime="{{ $item->updated_at?->toAtomString() }}" title="{{ $item->updated_at?->format('d/m/Y H:i') }}">
                            {{ $item->updated_at?->locale('es')->diffForHumans() }}
                        </time>
                        <x-filament::icon icon="heroicon-m-chevron-right" />
                    </a>
                @empty
                    <div class="jn-empty">
                        <x-filament::icon icon="heroicon-o-link" class="size-8" />
                        <h3>Aún no hay actividad</h3>
                        <p>Aquí verás la última edición de cada ficha con enlaces.</p>
                    </div>
                @endforelse
            </section>

            <section class="jn-list">
                <h2 class="mk-heading"><x-filament::icon icon="heroicon-o-inbox" />Pendientes <span>{{ number_format($pendingCount) }}</span></h2>
                @foreach ($groups as $group)
                    @if ($group['pending'])
                        <div class="mk-subhead">
                            <h3>{{ $group['label'] }} sin enlaces</h3>
                            <a wire:navigate href="{{ $group['withoutUrl'] }}" aria-label="Ver {{ $group['label'] }} sin enlaces">Ver {{ $group['pending'] }} →</a>
                        </div>
                        @foreach ($group['preview'] as $record)
                            <a class="mk-row mk-short" wire:navigate href="{{ $group['page']::getUrl(['ficha' => $record->id]) }}">
                                <span class="mk-detail">
                                    <strong>{{ $record->legal_name }}</strong>
                                    @if ($record->tax_id)<small>RUC {{ $record->tax_id }}</small>@endif
                                </span>
                                <x-filament::icon icon="heroicon-m-chevron-right" />
                            </a>
                        @endforeach
                    @endif
                @endforeach
                @if (! $pendingCount)
                    <div class="jn-empty">
                        @if (array_sum(array_column($groups, 'total')))
                            <x-filament::icon icon="heroicon-o-check-circle" class="size-8" />
                            <h3>Sin pendientes</h3>
                            <p>Todas las fichas disponibles tienen al menos un enlace.</p>
                        @else
                            <h3>Sin fichas disponibles</h3>
                            <p>No hay empresas ni clientes disponibles para tu usuario.</p>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-filament-panels::page>

<div class="mk-history">
    <h3>{{ $record->legal_name }}</h3>
    <p>{{ $type === 'client' ? 'Cliente' : 'Empresa' }} @if ($record->tax_id) · RUC {{ $record->tax_id }} @endif</p>
    @forelse ($changes as $entry)
        <article wire:key="change-{{ $entry->id }}">
            <div class="mk-event">
                <strong>{{ $fields[$entry->field] ?? 'Recurso' }}</strong>
                <span>{{ $entry->restored_from_id ? 'Restauración' : (blank($entry->new_value) ? 'Eliminación' : (blank($entry->previous_value) ? 'Alta' : 'Edición')) }}</span>
            </div>
            <small>{{ $entry->author?->name ?? 'Usuario no disponible' }} · {{ $entry->created_at->format('d/m/Y H:i:s') }}</small>
            <dl>
                <div><dt>Antes</dt><dd>{{ $entry->previous_value ?? 'Sin valor' }}</dd></div>
                <div><dt>Después</dt><dd>{{ $entry->new_value ?? 'Sin valor' }}</dd></div>
            </dl>
            @if ($canRestore && $entry->field !== 'notes' && filled($entry->previous_value) && $entry->previous_value !== $record->marketingAssetLinks?->getAttribute($entry->field))
                <button type="button" class="mk-recover"
                    wire:click="replaceMountedAction('restoreLink', { type: '{{ $type }}', id: {{ $record->id }}, change: {{ $entry->id }} })">
                    <x-filament::icon icon="heroicon-o-arrow-uturn-left" class="size-4" /> Recuperar enlace anterior
                </button>
            @endif
        </article>
    @empty
        <div class="mk-history-empty">Aún no hay cambios registrados. Aquí aparecerán las próximas ediciones de esta ficha.</div>
    @endforelse
    @if ($changes->hasPages())
        <nav aria-label="Páginas del historial">
            <button type="button" @disabled($changes->onFirstPage()) wire:click="$set('historyPage', {{ $changes->currentPage() - 1 }})">Anterior</button>
            <span>Página {{ $changes->currentPage() }}</span>
            <button type="button" @disabled(! $changes->hasMorePages()) wire:click="$set('historyPage', {{ $changes->currentPage() + 1 }})">Siguiente</button>
        </nav>
    @endif
</div>

@php
    $field = $byArea ? 'areaId' : 'companyId';
    $key = $byArea ? 'Company' : 'Client';
    $label = $target?->nombre ?? $target?->legal_name;
@endphp
<section class="ja-box ja-assignment">
    @if ($targets->isEmpty())
        <p>{{ $byArea ? 'No hay áreas disponibles' : 'No hay empresas disponibles' }}</p>
    @else
        <div class="ja-actions">
            <label>{{ $byArea ? 'Área' : 'Empresa' }}
                <select wire:model.live="{{ $field }}">
                    <option value="">Selecciona {{ $byArea ? 'un área' : 'una empresa' }}</option>
                    @foreach ($targets as $option)
                        <option value="{{ $option->id }}">{{ $byArea ? $option->nombre : $option->legal_name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Buscar
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Razón social o RUC">
            </label>
        </div>
        @if ($target)
            <div class="ja-line">
                <span>{{ $byArea ? $label.' · '.$linked.($linked === 1 ? ' empresa asignada' : ' empresas asignadas') : 'Clientes asignados a '.$label.': '.$linked }}</span>
                @if (! $byArea && $assignedClientsUrl)
                    <a class="ja-link" href="{{ $assignedClientsUrl }}" wire:navigate>Ver clientes asignados</a>
                @endif
            </div>
            <div class="ja-period">
                <button type="button" wire:click="switchList(false)" aria-pressed="{{ $assigned ? 'false':'true' }}">{{ $byArea ? 'Empresas disponibles' : 'Clientes por asignar' }}</button>
                <button type="button" wire:click="switchList(true)" aria-pressed="{{ $assigned ? 'true':'false' }}">{{ $byArea ? 'Asignadas' : 'Asignados' }} ({{ $linked }})</button>
            </div>
            <p>{{ $count }} {{ $count === 1 ? 'resultado' : 'resultados' }} · {{ $assigned ? 'Marca los vínculos que quieres retirar.' : 'Marca los registros que quieres asignar.' }}</p>
            <div class="ja-options grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                @forelse ($rows as $row)
                    <label wire:key="choice-{{ $target->id }}-{{ (int)$assigned }}-{{ $row->id }}">
                        <input type="checkbox" wire:model.live="{{ $assigned ? 'removeIds' : 'selected'.$key.'Ids' }}" value="{{ $row->id }}">
                        <span>{{ $row->legal_name }}<small>{{ $row->tax_id ? 'RUC '.$row->tax_id : 'RUC no registrado' }} · {{ $byArea ? $row->company_code : $row->client_code }}</small></span>
                    </label>
                @empty
                    <p class="col-span-full">{{ $search ? 'Sin coincidencias. Prueba otra búsqueda.' : ($assigned ? 'Todavía no hay asignaciones.' : 'No hay registros pendientes de asignar.') }}</p>
                @endforelse
            </div>
            @if ($last > 1)
                <div class="ja-period">
                    <button wire:click="previous{{ $key }}Page" @disabled($current <= 1)>Anterior</button>
                    Página {{ $current }} de {{ $last }}
                    <button wire:click="next{{ $key }}Page" @disabled($current >= $last)>Siguiente</button>
                </div>
            @endif
            @if ($removeIds)
                <p class="ja-notice">{{ $byArea ? 'Retirar una empresa cambia el acceso de los usuarios del área.' : 'Se eliminará el vínculo y sus datos específicos. Se conserva el cliente maestro.' }}</p>
            @endif
            @foreach ($errors->all() as $message)<p role="alert">{{ $message }}</p>@endforeach
            <div class="ja-line ja-commit">
                <b>{{ count($selected) }} por asignar · {{ count($removeIds) }} por retirar</b>
                <x-filament::button wire:click="applyChanges" wire:loading.attr="disabled" :disabled="! $selected && ! $removeIds"
                    wire:confirm="¿Guardar los cambios para {{ $label }}? Se asignarán {{ count($selected) }} registros y se retirarán {{ count($removeIds) }}.">Guardar cambios</x-filament::button>
            </div>
        @endif
    @endif
</section>

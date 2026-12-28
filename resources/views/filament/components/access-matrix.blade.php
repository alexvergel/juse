@php
    $selected = array_map('strval', $getState() ?? []);
    $values = $getLivewire()->data;
    $area = \App\Models\Area::with('companies')->find($values['area_id'] ?? null);
    $groups = ['companies'=>'Empresas','company_catalog'=>'Productos por empresa','catalog'=>'Catálogo','clients'=>'Clientes','valuations'=>'Valorizaciones',
        'marketing'=>'Marketing', ...\App\Models\WorkspaceRecord::MARKETING, ...\App\Models\WorkspaceRecord::SYSTEMS];
    $permissions = \Spatie\Permission\Models\Permission::where('guard_name','web')
        ->where('name', '!=', 'valuations.unlock')
        ->get()->groupBy(fn ($p) => explode('.', $p->name)[0]);
@endphp
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="ja-box ja-matrix" x-data="{ term: '' }">
        <strong>Vista previa · {{ $area?->nombre ?? 'Selecciona un área' }}</strong>
        <p>{{ \App\Services\PanelCatalog::labels($values['panel_ids'] ?? []) ?: 'Sin paneles habilitados' }}</p>
        <p>{{ count($selected) }} {{ count($selected) === 1 ? 'permiso' : 'permisos' }} · {{ $area?->companies->where('is_active',true)->pluck('legal_name')->join(', ') ?: 'Sin empresas activas en el área' }}</p>
        <small>Marketing y Sistemas permiten consultar los registros con acceso al panel y empresa. Marca las operaciones adicionales. Gestionar puede incluir varias acciones.</small>
        <input type="search" x-model="term" placeholder="Buscar módulo o permiso" aria-label="Buscar módulo o permiso">
        @foreach ($permissions as $key => $rows)
            <fieldset wire:key="matrix-{{ $key }}" x-show="$el.textContent.toLowerCase().includes(term.toLowerCase())">
                <legend>{{ $groups[$key] ?? $key }}</legend>
                <div>
                    @foreach ($rows as $permission)
                        <label title="{{ \App\Services\PermissionCatalog::description($permission->name) }}">
                            <input type="checkbox" wire:model.live="{{ $getStatePath() }}" value="{{ $permission->id }}" @checked(in_array((string)$permission->id, $selected,true)) @disabled($isDisabled())>
                            {{ \App\Services\PermissionCatalog::label($permission->name) }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
    </div>
</x-dynamic-component>

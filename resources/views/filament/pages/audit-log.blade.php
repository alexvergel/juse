<x-filament-panels::page>
    <div class="space-y-6">
        <section class="fi-section rounded-xl border p-5">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-base font-semibold text-slate-950 dark:text-white">Operaciones registradas</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Filtra por fecha, usuario, acción o tipo de registro.
                    </p>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <a
                        href="{{ route('filament.administracion.pages.auditoria') }}"
                        class="fi-btn fi-btn-color-primary inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold"
                    >
                        <x-filament::icon icon="heroicon-o-arrow-path" class="size-4" />
                        Limpiar filtros
                    </a>
                    <button
                        wire:click="export"
                        wire:loading.attr="disabled"
                        wire:target="export"
                        class="fi-btn fi-btn-color-success inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold"
                    >
                        <x-filament::icon icon="heroicon-o-arrow-down-tray" class="size-4" />
                        <span wire:loading.remove wire:target="export">Exportar Excel</span>
                        <span wire:loading wire:target="export">Preparando archivo...</span>
                    </button>
                </div>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5">
                <div>
                    <label for="audit-date-from" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Desde</label>
                    <input id="audit-date-from" type="date" wire:model="dateFrom" class="fi-input w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white">
                    @error('dateFrom')
                        <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="audit-date-to" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Hasta</label>
                    <input id="audit-date-to" type="date" wire:model="dateTo" class="fi-input w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white">
                    @error('dateTo')
                        <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="audit-actor" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Usuario</label>
                    <input id="audit-actor" type="text" wire:model="actor" placeholder="Buscar por nombre o correo" class="fi-input w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white">
                    @error('actor')
                        <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="audit-event" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Acción</label>
                    <select id="audit-event" wire:model="event" class="fi-input w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white">
                        <option value="">Todas</option>
                        @foreach ($events as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-4 xl:col-span-1">
                    <label for="audit-subject-type" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Tipo de registro</label>
                    <select id="audit-subject-type" wire:model="subjectType" class="fi-input w-full rounded-lg border-gray-300 shadow-sm dark:border-white/10 dark:bg-gray-950 dark:text-white">
                        <option value="">Todos</option>
                        @foreach ($subjectTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="fi-section @container overflow-hidden rounded-xl border p-0">
            @if ($activities->isEmpty())
                <p class="px-4 py-8 text-center text-sm text-slate-600 dark:text-slate-400">
                    No hay registros de auditoría que coincidan con los filtros aplicados.
                </p>
            @else
                <p class="px-4 pt-3 text-xs text-slate-600 dark:text-slate-400 @min-[832px]:hidden">
                    Desliza la tabla horizontalmente para ver todos los campos.
                </p>
                <div
                    class="overflow-x-auto"
                    role="region"
                    aria-label="Tabla de operaciones"
                    tabindex="0"
                >
                    <table class="fi-ta w-full min-w-[52rem] text-left">
                        <caption class="sr-only">Operaciones registradas en la auditoría.</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="fi-ta-header-cell">Fecha</th>
                                <th scope="col" class="fi-ta-header-cell">Usuario</th>
                                <th scope="col" class="fi-ta-header-cell">Acción</th>
                                <th scope="col" class="fi-ta-header-cell">Registro</th>
                                <th scope="col" class="fi-ta-header-cell">Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($activities as $activity)
                                <tr class="fi-ta-row">
                                    <td class="fi-ta-cell">{{ $activity->created_at->format('d/m/Y H:i:s') }}</td>
                                    <td class="fi-ta-cell">
                                        {{ $activity->causer instanceof User
                                            ? "{$activity->causer->first_names} {$activity->causer->paternal_surname}"
                                            : 'Sistema' }}
                                    </td>
                                    <td class="fi-ta-cell">
                                        {{ \App\Services\AuditLogFormatter::actionLabel($activity->event) }}
                                    </td>
                                    <td class="fi-ta-cell">
                                        {{ \App\Services\AuditLogFormatter::subjectTypeLabel($activity->subject_type) }}
                                    </td>
                                    <td class="fi-ta-cell">
                                        {{ \App\Services\AuditLogFormatter::detail($activity->description, $activity->event) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $activities->links() }}
            @endif
        </section>
    </div>
</x-filament-panels::page>
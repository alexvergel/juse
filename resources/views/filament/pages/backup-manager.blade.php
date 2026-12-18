<x-filament-panels::page>
    <div class="space-y-6">
        <section class="fi-section rounded-xl border p-5">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-base font-semibold text-slate-950 dark:text-white">Copias disponibles</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Crea una copia de la base de datos o descarga una existente.
                    </p>
                </div>
                <button
                    wire:click="createBackup"
                    wire:loading.attr="disabled"
                    wire:target="createBackup"
                    class="fi-btn fi-btn-color-primary inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold"
                >
                    <x-filament::icon icon="heroicon-o-arrow-path" class="size-4" />
                    <span wire:loading.remove wire:target="createBackup">Solicitar copia de base de datos</span>
                    <span wire:loading wire:target="createBackup">Creando copia de base de datos...</span>
                </button>
            </div>
        </section>

        <section class="fi-section @container overflow-hidden rounded-xl border p-0">
            @if ($backups === [])
                <p class="px-4 py-8 text-center text-sm text-slate-600 dark:text-slate-400">
                    No hay copias de seguridad disponibles.
                </p>
            @else
                <p class="px-4 pt-3 text-xs text-slate-600 dark:text-slate-400 @min-[640px]:hidden">
                    Desliza la tabla horizontalmente para ver todos los campos.
                </p>
                <div
                    class="overflow-x-auto"
                    role="region"
                    aria-label="Tabla de copias de seguridad"
                    tabindex="0"
                >
                    <table class="fi-ta w-full min-w-[40rem] text-left">
                        <caption class="sr-only">Listado de copias de seguridad disponibles.</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="fi-ta-header-cell">Nombre</th>
                                <th scope="col" class="fi-ta-header-cell">Tamaño</th>
                                <th scope="col" class="fi-ta-header-cell">Fecha</th>
                                <th scope="col" class="fi-ta-header-cell">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($backups as $backup)
                                <tr class="fi-ta-row">
                                    <td class="fi-ta-cell">{{ $backup['name'] }}</td>
                                    <td class="fi-ta-cell">{{ $backup['size'] }}</td>
                                    <td class="fi-ta-cell">{{ $backup['created_at']->format('d/m/Y H:i:s') }}</td>
                                    <td class="fi-ta-cell">
                                        <div class="flex items-center gap-3">
                                            <button
                                                type="button"
                                                wire:click="downloadBackup('{{ $backup['token'] }}')"
                                                wire:loading.attr="disabled"
                                                wire:target="downloadBackup"
                                                class="fi-link text-sm font-semibold text-cyan-700 disabled:opacity-50 dark:text-cyan-400"
                                            >
                                                Descargar
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="deleteBackup('{{ $backup['token'] }}')"
                                                wire:confirm="¿Eliminar esta copia de seguridad? Esta acción no se puede deshacer."
                                                wire:loading.attr="disabled"
                                                wire:target="deleteBackup"
                                                class="fi-link text-sm font-semibold text-red-600 disabled:opacity-50 dark:text-red-400"
                                            >
                                                Eliminar
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
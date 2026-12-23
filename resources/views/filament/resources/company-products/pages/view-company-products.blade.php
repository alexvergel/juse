<x-filament-panels::page>
    <div class="space-y-6">
        @if ($products->isEmpty())
            <x-filament::section>
                <div class="flex items-start gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-300" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-cube" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-base font-semibold text-gray-950 dark:text-white">Esta empresa no tiene productos asignados</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Los productos se mostrarán aquí después de asignarlos.</p>
                    </div>
                </div>
            </x-filament::section>
        @else
            <x-filament::section>
                <div class="overflow-x-auto">
                    <table class="fi-ta w-full min-w-[680px] text-left">
                        <caption class="sr-only">
                            Productos asignados a {{ $company->legal_name }}.
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col" class="fi-ta-header-cell">Rubro</th>
                                <th scope="col" class="fi-ta-header-cell">Código</th>
                                <th scope="col" class="fi-ta-header-cell">Descripción</th>
                                <th scope="col" class="fi-ta-header-cell text-right">Precio</th>
                                <th scope="col" class="fi-ta-header-cell text-center">Estado</th>
                                <th scope="col" class="fi-ta-header-cell text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                            @foreach ($products as $record)
                                @php
                                    $masterProduct = $record->masterProduct;
                                    $amountPrefix = $record->currency === 'USD' ? '$' : 'S/';
                                @endphp
                                <tr class="fi-ta-row transition-colors hover:bg-slate-50/50 dark:hover:bg-white/5">
                                    <td class="fi-ta-cell px-3 py-3 text-slate-700 dark:text-slate-200">
                                        {{ \App\Models\MasterProduct::RUBROS[$masterProduct->rubro] ?? $masterProduct->rubro }}
                                    </td>
                                    <td class="fi-ta-cell px-3 py-3">
                                        <span class="font-medium text-slate-950 dark:text-white">
                                            {{ $masterProduct->code }}
                                        </span>
                                        @if (filled($record->company_code))
                                            <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                                Empresa: {{ $record->company_code }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="fi-ta-cell max-w-[280px] px-3 py-3 text-slate-700 dark:text-slate-200">
                                        <span class="block truncate" title="{{ $masterProduct->description }}">
                                            {{ $masterProduct->description }}
                                        </span>
                                        <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">
                                            {{ $masterProduct->type === 'spare_part' ? 'Repuesto' : 'Producto' }}
                                            · {{ filled($masterProduct->product_category) ? $masterProduct->product_category : 'Sin clasificar' }}
                                        </span>
                                    </td>
                                    <td class="fi-ta-cell px-3 py-3 text-right tabular-nums text-slate-700 dark:text-slate-200">
                                        {{ $amountPrefix }}
                                        {{ number_format((float) $record->price, 2, '.', ',') }}
                                        <span class="block text-xs text-slate-500 dark:text-slate-400">
                                            {{ $record->currency }}
                                        </span>
                                    </td>
                                    <td class="fi-ta-cell px-3 py-3 text-center">
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold
                                            {{ $record->is_active
                                                ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300'
                                                : 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300' }}">
                                            <span class="size-1.5 rounded-full bg-current"></span>
                                            {{ $record->is_active ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </td>
                                    <td class="fi-ta-cell px-3 py-3 text-right">
                                        @can('update', $record)
                                            <a
                                                href="{{ \App\Filament\Resources\CompanyProducts\CompanyProductResource::getUrl('edit', ['record' => $record->getKey()]) }}"
                                                wire:navigate
                                                class="fi-link text-sm font-semibold text-cyan-700 hover:underline dark:text-cyan-400"
                                            >
                                                Editar
                                            </a>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

            <div class="flex flex-col gap-3 border-t border-gray-200 pt-4 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Mostrando {{ $products->firstItem() }}–{{ $products->lastItem() }}
                    de {{ number_format($products->total(), 0, ',', '.') }} productos
                </p>

                {{ $products->links('filament.components.navigation-pagination') }}
            </div>
        @endif
    </div>
</x-filament-panels::page>

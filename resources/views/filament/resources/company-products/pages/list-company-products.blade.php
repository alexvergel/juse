<x-filament-panels::page>
    @if ($companies->isEmpty())
        <section class="fi-section rounded-xl border px-5 py-10 text-center">
            <x-filament::icon
                icon="heroicon-o-building-office"
                class="mx-auto size-8 text-slate-400 dark:text-slate-500"
            />
            <p class="mt-3 text-sm font-semibold text-slate-900 dark:text-white">
                No hay empresas con productos asignados
            </p>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Asigna productos a una empresa para comenzar.
            </p>
        </section>
    @else
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            @foreach ($companies as $company)
                @php
                    $assignedProducts = $company->catalogProducts;
                    $activeCount = $assignedProducts->where('is_active', true)->count();
                @endphp

                <section class="fi-section min-w-0 rounded-xl border">
                    <header class="flex items-center justify-between gap-4 border-b px-5 py-4 dark:border-white/10">
                        <div class="min-w-0">
                            <h2 class="truncate text-base font-semibold text-slate-950 dark:text-white">
                                {{ $company->legal_name }}
                            </h2>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                {{ $assignedProducts->count() }}
                                {{ \Illuminate\Support\Str::plural('producto asignado', $assignedProducts->count()) }}
                                · {{ $activeCount }} activos
                            </p>
                        </div>
                    </header>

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
                                @foreach ($assignedProducts as $record)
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
                                                    class="fi-link text-sm font-semibold text-cyan-700 dark:text-cyan-400 hover:underline"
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
                </section>
            @endforeach
        </div>

        <div class="mt-4 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Mostrando {{ $companies->firstItem() }} a {{ $companies->lastItem() }}
                de {{ $companies->total() }} empresas
            </p>

            {{ $companies->links() }}
        </div>
    @endif
</x-filament-panels::page>

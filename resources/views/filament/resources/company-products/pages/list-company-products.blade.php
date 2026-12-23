<x-filament-panels::page>
    <div class="space-y-6">
        @if ($companies->isEmpty())
            <x-filament::section>
                <div class="flex items-start gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-300" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-building-office" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-base font-semibold text-gray-950 dark:text-white">No hay empresas con productos asignados</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Las empresas aparecerán aquí cuando tengan productos asignados.</p>
                    </div>
                </div>
            </x-filament::section>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3">
                @foreach ($companies as $company)
                    <article class="h-full">
                        <x-filament::section class="h-full">
                            <div class="flex items-start gap-3">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-300" aria-hidden="true">
                                    <x-filament::icon icon="heroicon-o-building-office" class="size-5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Empresa</p>
                                    <h3 class="mt-1 break-words text-base font-semibold text-gray-950 dark:text-white">{{ $company->legal_name }}</h3>
                                </div>
                            </div>

                            <dl class="mt-5 grid grid-cols-2 gap-3">
                                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-white/10 dark:bg-white/[.03]">
                                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Productos asignados</dt>
                                    <dd class="mt-1 text-lg font-semibold tabular-nums text-gray-950 dark:text-white">
                                        {{ number_format($company->catalog_products_count, 0, ',', '.') }}
                                    </dd>
                                </div>
                                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-white/10 dark:bg-white/[.03]">
                                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Disponibles</dt>
                                    <dd class="mt-1 text-lg font-semibold tabular-nums text-gray-950 dark:text-white">
                                        {{ number_format($company->active_catalog_products_count, 0, ',', '.') }}
                                    </dd>
                                </div>
                            </dl>

                            <div class="mt-5 border-t border-gray-200 pt-4 dark:border-white/10">
                                <a
                                    href="{{ \App\Filament\Resources\CompanyProducts\CompanyProductResource::getUrl('company-products', ['company' => $company->getKey()]) }}"
                                    wire:navigate
                                    aria-label="Ver productos de {{ $company->legal_name }}"
                                    class="fi-link inline-flex items-center gap-2 text-sm font-semibold"
                                >
                                    <span>Ver productos</span>
                                    <x-filament::icon icon="heroicon-m-arrow-right" class="size-4" aria-hidden="true" />
                                </a>
                            </div>
                        </x-filament::section>
                    </article>
                @endforeach
            </div>

            <div class="flex flex-col gap-3 border-t border-gray-200 pt-4 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Mostrando {{ $companies->firstItem() }}–{{ $companies->lastItem() }}
                    de {{ number_format($companies->total(), 0, ',', '.') }} empresas
                </p>

                {{ $companies->links('filament.components.navigation-pagination') }}
            </div>
        @endif
    </div>
</x-filament-panels::page>

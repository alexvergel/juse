<x-filament-panels::page>
    <div class="space-y-6">
        @if ($companies->isEmpty())
            <x-filament::section role="status">
                <div class="flex items-start gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-300" aria-hidden="true">
                        <x-filament::icon icon="heroicon-o-building-office" class="size-5" />
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-gray-950 dark:text-white">No hay empresas disponibles</h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">No tienes empresas activas con permiso para asignarles productos.</p>
                    </div>
                </div>
            </x-filament::section>
        @else
            <div class="ja-period" aria-label="Progreso">
                <b>1 · Empresa y rubro</b><span>→</span>
                <b>2 · Selección aleatoria</b><span>→</span>
                <b>3 · Confirmar</b>
            </div>
            <div class="ja-actions ja-stats"><span>{{ number_format($availableCount) }} disponibles</span><strong>{{ number_format($previewTotal) }} seleccionados</strong><span>{{ number_format($assignedProductsCount) }} asignados</span></div>
            <x-filament::section>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <div>
                        <label for="companyId" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Empresa</label>
                        <select
                            id="companyId"
                            wire:model.live="companyId"
                            aria-invalid="{{ $errors->has('companyId') ? 'true' : 'false' }}"
                            aria-describedby="companyId-error"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-950 shadow-sm outline-none focus:border-cyan-700 focus:ring-2 focus:ring-cyan-700/20 dark:border-white/15 dark:bg-slate-950 dark:text-white"
                        >
                            @foreach ($companies as $companyOption)
                                <option value="{{ $companyOption->getKey() }}">{{ $companyOption->legal_name }}</option>
                            @endforeach
                        </select>
                        @error('companyId')
                            <p id="companyId-error" role="alert" class="mt-1.5 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="rubro" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Rubro</label>
                        <select
                            id="rubro"
                            wire:model.live="rubro"
                            aria-invalid="{{ $errors->has('rubro') ? 'true' : 'false' }}"
                            aria-describedby="rubro-error"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-950 shadow-sm outline-none focus:border-cyan-700 focus:ring-2 focus:ring-cyan-700/20 dark:border-white/15 dark:bg-slate-950 dark:text-white"
                        >
                            @foreach ($rubroOptions as $rubroValue => $rubroLabel)
                                <option value="{{ $rubroValue }}">{{ $rubroLabel }}</option>
                            @endforeach
                        </select>
                        @error('rubro')
                            <p id="rubro-error" role="alert" class="mt-1.5 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="quantity" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Cantidad de productos</label>
                        <input
                            id="quantity"
                            type="number"
                            min="1"
                            max="{{ max($availableCount, 1) }}" @disabled(!$availableCount)
                            step="1"
                            wire:model.blur="quantity"
                            aria-invalid="{{ $errors->has('quantity') ? 'true' : 'false' }}"
                            aria-describedby="quantity-help quantity-error"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-950 shadow-sm outline-none focus:border-cyan-700 focus:ring-2 focus:ring-cyan-700/20 dark:border-white/15 dark:bg-slate-950 dark:text-white"
                        >
                        <p id="quantity-help" class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                            @if ($availableCount > 0)
                                Elige entre 1 y {{ number_format($availableCount, 0, ',', '.') }} productos disponibles para esta empresa y rubro.
                            @else
                                No hay productos disponibles para esta empresa y rubro. Elige otro rubro o empresa.
                            @endif
                        </p>
                        @error('quantity')
                            <p id="quantity-error" role="alert" class="mt-1.5 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-col justify-between gap-4 border-t border-slate-200 pt-4 dark:border-white/10 sm:flex-row sm:items-center">
                    <div class="max-w-2xl space-y-2">
                        <p class="text-sm leading-6 text-slate-600 dark:text-slate-300">
                            La selección se equilibra entre familias y no repite productos ya asignados a esta empresa.
                        </p>
                        @if ($company instanceof \App\Models\Company)
                            <p class="text-sm leading-6 text-slate-600 dark:text-slate-300">
                                <span class="font-medium text-slate-800 dark:text-slate-100">Productos asignados a {{ $company->legal_name }}:</span>
                                {{ number_format($assignedProductsCount, 0, ',', '.') }}
                                @if ($assignedProductsUrl)
                                    <a
                                        href="{{ $assignedProductsUrl }}"
                                        wire:navigate
                                        class="font-semibold text-cyan-800 underline underline-offset-4 hover:text-cyan-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 dark:text-cyan-300 dark:hover:text-cyan-200"
                                    >
                                        Ver productos asignados
                                    </a>
                                @endif
                            </p>
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="generateSelection"
                        wire:loading.attr="disabled"
                        wire:target="generateSelection"
                        @disabled($availableCount === 0)
                        class="inline-flex shrink-0 items-center justify-center rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-cyan-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 disabled:cursor-not-allowed disabled:bg-slate-400 dark:disabled:bg-slate-700"
                    >
                        <span wire:loading.remove wire:target="generateSelection">Generar selección aleatoria</span>
                        <span wire:loading wire:target="generateSelection">Preparando selección…</span>
                    </button>
                </div>
            </x-filament::section>

            @if ($previewProductIds !== [])
                <x-filament::section aria-labelledby="preview-heading">
                    <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                        <div>
                            <h2 id="preview-heading" class="text-base font-semibold text-slate-950 dark:text-white">Revisa la selección</h2>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                {{ number_format($previewTotal, 0, ',', '.') }} productos de {{ number_format($familyCount, 0, ',', '.') }} familias.
                            </p>
                        </div>
                        <p class="text-sm font-medium text-slate-700 dark:text-slate-200">
                            {{ $rubroOptions[$rubro] ?? $rubro }}
                        </p>
                    </div>

                    @if ($previewProducts->count() !== $previewTotal)
                        <p role="alert" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-300/30 dark:bg-amber-300/10 dark:text-amber-100">
                            Algunos productos cambiaron o ya fueron asignados. Genera una nueva selección antes de confirmar.
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[760px] divide-y divide-slate-200 text-left text-sm dark:divide-white/10">
                                <thead class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                                    <tr>
                                        <th scope="col" class="px-3 py-3">Familia</th>
                                        <th scope="col" class="px-3 py-3">Código</th>
                                        <th scope="col" class="px-3 py-3">Descripción</th>
                                        <th scope="col" class="px-3 py-3 text-right">Precio inicial (PEN)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                    @foreach ($previewRows as $product)
                                        <tr wire:key="preview-product-{{ $product->getKey() }}">
                                            <td class="px-3 py-3 text-slate-700 dark:text-slate-200">{{ $product->family ?: 'Sin familia' }}</td>
                                            <td class="px-3 py-3 font-medium text-slate-900 dark:text-white">{{ $product->code }}</td>
                                            <td class="max-w-xl px-3 py-3 text-slate-700 dark:text-slate-200">{{ $product->description }}</td>
                                            <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums text-slate-700 dark:text-slate-200">
                                                S/ {{ number_format((float) $product->price_pen, 2, '.', ',') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="flex flex-col justify-between gap-3 border-t border-slate-200 pt-4 dark:border-white/10 sm:flex-row sm:items-center">
                            @if ($lastPreviewPage > 1)
                            <nav class="flex items-center gap-3" aria-label="Páginas de productos seleccionados">
                                <button
                                    type="button"
                                    wire:click="previousPreviewPage"
                                    @disabled($previewPage <= 1)
                                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 disabled:cursor-not-allowed disabled:opacity-50 dark:border-white/15 dark:text-slate-200 dark:hover:bg-white/5"
                                >
                                    Anterior
                                </button>
                                <span class="text-sm text-slate-600 dark:text-slate-300">
                                    Página {{ $previewPage }} de {{ $lastPreviewPage }}
                                </span>
                                <button
                                    type="button"
                                    wire:click="nextPreviewPage"
                                    @disabled($previewPage >= $lastPreviewPage)
                                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 disabled:cursor-not-allowed disabled:opacity-50 dark:border-white/15 dark:text-slate-200 dark:hover:bg-white/5"
                                >
                                    Siguiente
                                </button>
                            </nav>
                            @endif

                            <div class="flex flex-col gap-2 sm:flex-row">
                                <button
                                    type="button"
                                    wire:click="generateSelection"
                                    wire:loading.attr="disabled"
                                    wire:target="generateSelection"
                                    class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 disabled:cursor-not-allowed disabled:opacity-50 dark:border-white/15 dark:text-slate-200 dark:hover:bg-white/5"
                                >
                                    Generar otra selección
                                </button>
                                <button
                                    type="button"
                                    wire:click="confirmAssignment" wire:confirm="¿Asignar {{ $previewTotal }} productos a {{ $company?->legal_name }}?"
                                    wire:loading.attr="disabled"
                                    wire:target="confirmAssignment"
                                    @disabled($previewProducts->count() !== $previewTotal)
                                    class="rounded-lg bg-cyan-700 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-cyan-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 disabled:cursor-not-allowed disabled:bg-slate-400 dark:disabled:bg-slate-700"
                                >
                                    Asignar {{ number_format($previewTotal, 0, ',', '.') }} productos
                                </button>
                            </div>
                        </div>

                        @error('previewProductIds')
                            <p role="alert" class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    @endif
                </x-filament::section>
            @endif

            <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
                La asignación no reduce ni modifica el catálogo maestro. Cada empresa recibe sus propios registros y el precio inicial en soles; luego puedes ajustarlo sin cambiar el precio maestro.
            </p>
        @endif
    </div>
</x-filament-panels::page>

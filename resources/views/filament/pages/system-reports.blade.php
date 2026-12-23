@php
    $tableWidthClass = match ($reportType) {
        'company_products' => 'min-w-[80rem]',
        'company_clients', 'products' => 'min-w-[64rem]',
        default => 'min-w-full',
    };
    $nowrapColumns = match ($reportType) {
        'companies', 'clients' => [1, 2, 3],
        'products' => [0, 1, 3, 4, 5],
        'company_products' => [1, 3, 4, 5, 6, 7],
        'company_clients' => [2, 3, 4],
        default => [],
    };
@endphp

<x-filament-panels::page>
    <div class="space-y-6 ja-reports">
        <div class="ja-period">
            @foreach (['today' => 'Hoy', 'week' => 'Esta semana', 'month' => 'Este mes'] as $range => $text)
                <button type="button" wire:click="period('{{ $range }}')">{{ $text }}</button>
            @endforeach
            <button class="ja-link" wire:click="clearFilters" type="button">Limpiar filtros</button>
        </div>
        <details class="ja-details" x-data x-init="$el.open = window.innerWidth >= 768" @if (!$filtersAreValid) open @endif>
            <summary>Filtros · {{ $reportTypes[$reportType] ?? 'Reporte' }}</summary>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6" aria-labelledby="system-report-filters-heading">
            <div class="flex flex-col gap-1">
                <h2 id="system-report-filters-heading" class="text-base font-semibold text-slate-950 dark:text-white">
                    Criterios del reporte
                </h2>
                <p class="text-sm text-slate-600 dark:text-slate-400">
                    Elige los datos y aplica filtros para consultar registros específicos.
                </p>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="system-report-type" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">
                        Tipo de reporte
                    </label>
                    <select
                        id="system-report-type"
                        wire:model.live="reportType"
                        class="block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-cyan-700 focus:ring-cyan-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                    >
                        @foreach ($reportTypes as $type => $label)
                            <option value="{{ $type }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('reportType')
                        <p class="mt-1.5 text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="system-report-status" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">
                        Estado
                    </label>
                    <select
                        id="system-report-status"
                        wire:model.live="status"
                        class="block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-cyan-700 focus:ring-cyan-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                    >
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')
                        <p class="mt-1.5 text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">
                        Datos de exportación
                    </label>
                    <label class="flex min-h-11 items-center gap-3 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200">
                        <input
                            type="checkbox"
                            wire:model.live="completeData"
                            class="size-4 rounded border-slate-300 text-cyan-800 focus:ring-cyan-700 dark:border-slate-600 dark:bg-slate-900"
                        >
                        <span>Exportar datos completos</span>
                    </label>
                    @error('completeData')
                        <p class="mt-1.5 text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                @if ($completeData && $reportType === 'companies')
                    <fieldset class="md:col-span-2 xl:col-span-4">
                        <legend class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">
                            Empresas para datos completos
                        </legend>
                        <div class="grid max-h-48 grid-cols-1 gap-2 overflow-y-auto rounded-xl border border-slate-300 bg-white p-3 sm:grid-cols-2 lg:grid-cols-3 dark:border-slate-700 dark:bg-slate-950">
                            @foreach ($companies as $company)
                                <label class="flex min-h-10 items-center gap-2 rounded-lg px-2 py-1 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-slate-800">
                                    <input
                                        type="checkbox"
                                        value="{{ $company->getKey() }}"
                                        wire:model.live="companyIds"
                                        class="size-4 rounded border-slate-300 text-cyan-800 focus:ring-cyan-700 dark:border-slate-600 dark:bg-slate-900"
                                    >
                                    <span>{{ $company->legal_name }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('companyIds')
                            <p class="mt-1.5 text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>
                        @enderror
                        @error('companyIds.*')
                            <p class="mt-1.5 text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>
                        @enderror
                    </fieldset>
                @elseif ($reportType !== 'companies')
                    <div>
                        <label for="system-report-company" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">
                            {{ in_array($reportType, ['clients', 'products'], true) ? 'Empresa vinculada' : 'Empresa' }}
                        </label>
                        <select
                            id="system-report-company"
                            wire:model.live="companyId"
                            class="block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-cyan-700 focus:ring-cyan-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                        >
                            <option value="">Todas las empresas</option>
                            @foreach ($companies as $company)
                                <option value="{{ $company->getKey() }}">{{ $company->legal_name }}</option>
                            @endforeach
                        </select>
                        @error('companyId')
                            <p class="mt-1.5 text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="{{ $reportType === 'companies' ? 'md:col-span-2 xl:col-span-2' : '' }}">
                        <label for="system-report-search" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">
                            Buscar
                        </label>
                        <input
                            id="system-report-search"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            maxlength="120"
                            placeholder="Nombre, RUC, código o descripción"
                            class="block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-500 focus:border-cyan-700 focus:ring-cyan-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-400"
                        >
                        @error('search')
                            <p class="mt-1.5 text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>
                        @enderror
                </div>

                <fieldset class="md:col-span-2 xl:col-span-2">
                        <legend class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">
                            Periodo de registro
                        </legend>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="system-report-date-from" class="mb-1.5 block text-xs font-medium text-slate-600 dark:text-slate-400">
                                    Desde
                                </label>
                                <input
                                    id="system-report-date-from"
                                    type="datetime-local"
                                    step="60"
                                    wire:model.live="dateFrom"
                                    class="block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-cyan-700 focus:ring-cyan-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                >
                                @error('dateFrom')
                                    <p class="mt-1.5 text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="system-report-date-to" class="mb-1.5 block text-xs font-medium text-slate-600 dark:text-slate-400">
                                    Hasta
                                </label>
                                <input
                                    id="system-report-date-to"
                                    type="datetime-local"
                                    step="60"
                                    wire:model.live="dateTo"
                                    class="block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-cyan-700 focus:ring-cyan-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                                >
                                @error('dateTo')
                                    <p class="mt-1.5 text-sm text-red-700 dark:text-red-300" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                </fieldset>
            </div>

            <div class="mt-5 flex flex-wrap items-center justify-end gap-3">
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200 dark:hover:bg-slate-800 dark:focus-visible:outline-cyan-300"
                >
                    <x-filament::icon icon="heroicon-o-arrow-path" class="size-4" />
                    Limpiar filtros
                </button>
            </div>
        </section>

        </details>
        <section class="space-y-4" aria-labelledby="system-report-preview-heading">
            <div class="ja-export flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="system-report-preview-heading" class="text-lg font-semibold text-slate-950 dark:text-white">
                        Vista previa
                    </h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                        {{ number_format($resultCount) }} {{ $resultCount === 1 ? 'registro' : 'registros' }} de {{ $reportTitle }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        wire:click="exportExcel"
                        wire:loading.attr="disabled"
                        wire:target="exportExcel"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-cyan-800 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-cyan-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 disabled:cursor-wait disabled:opacity-70 dark:bg-cyan-700 dark:hover:bg-cyan-600 dark:focus-visible:outline-cyan-300"
                    >
                        <x-filament::icon icon="heroicon-o-table-cells" class="size-4" wire:loading.remove wire:target="exportExcel" />
                        <span wire:loading.remove wire:target="exportExcel">Exportar Excel</span>
                        <span wire:loading wire:target="exportExcel">Preparando Excel…</span>
                    </button>
                    <button
                        type="button"
                        wire:click="exportPdf"
                        wire:loading.attr="disabled"
                        wire:target="exportPdf"
                        @disabled(! $canExportPdf)
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 transition-colors hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-700 disabled:cursor-not-allowed disabled:opacity-70 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:hover:bg-slate-800 dark:focus-visible:outline-cyan-300"
                    >
                        <x-filament::icon icon="heroicon-o-document-text" class="size-4" wire:loading.remove wire:target="exportPdf" />
                        <span wire:loading.remove wire:target="exportPdf">Exportar PDF</span>
                        <span wire:loading wire:target="exportPdf">Preparando PDF…</span>
                    </button>
                </div>
            </div>

            @if (! $canExportPdf)
                <p class="text-sm text-amber-800 dark:text-amber-300" role="status">
                    El PDF admite hasta {{ number_format($pdfRecordLimit) }} registros. Ajusta los filtros o usa Excel para exportar todos los resultados.
                </p>
            @endif

            @if ($completeData && !$canExportPdf)
                <div class="ja-period">
                    <label>Descargar por partes
                        <select x-data x-on:change="if ($el.value) { $wire.exportPdf(Number($el.value)); $el.value = '' }">
                            <option value="">Seleccionar registros</option>
                            @for ($part = 1; $part <= ceil($resultCount / $pdfRecordLimit); $part++)
                                <option value="{{ $part }}">PDF · {{ 1 + ($part - 1) * $pdfRecordLimit }} – {{ min($part * $pdfRecordLimit, $resultCount) }}</option>
                            @endfor
                        </select>
                    </label>
                </div>
            @endif
            @if (count($filterSummary) > 0)
                <ul class="flex flex-wrap gap-2" aria-label="Filtros aplicados">
                    @foreach ($filterSummary as $filter)
                        <li class="inline-flex min-h-8 items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <span class="font-semibold">{{ $filter['label'] }}:</span>
                            <span>{{ $filter['value'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($resultCount === 0)
                <p class="rounded-2xl border border-slate-200 bg-white px-5 py-8 text-center text-sm text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                    @if (! $filtersAreValid)
                        Corrige los criterios marcados para consultar los registros.
                    @elseif (count($filterSummary) > 0)
                        No hay registros que coincidan con los criterios seleccionados.
                    @else
                        Aún no hay registros para este reporte.
                    @endif
                </p>
            @else
                @if ($completeData)
                    <div data-complete-preview class="space-y-4">
                        @foreach ($rows as $row)
                            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                                <h3 class="break-words text-base font-semibold text-slate-950 dark:text-white">
                                    {{ is_float($row[0] ?? null) ? number_format($row[0], 4, '.', ',') : ($row[0] ?? '—') }}
                                </h3>
                                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($columns as $columnIndex => $column)
                                        @php($value = $row[$columnIndex] ?? '—')
                                        <div class="min-w-0">
                                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                                {{ $column }}
                                            </dt>
                                            <dd class="mt-1 break-words text-sm leading-6 text-slate-800 [overflow-wrap:anywhere] dark:text-slate-200">
                                                {{ is_float($value) ? number_format($value, 4, '.', ',') : $value }}
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div data-summary-preview class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        @if (in_array($reportType, ['company_products', 'company_clients', 'products'], true))
                            <p class="px-4 py-2 text-xs text-slate-600 dark:text-slate-400">
                                Desliza horizontalmente para consultar todos los campos.
                            </p>
                        @endif
                        <div class="overflow-x-auto">
                            <table class="{{ $tableWidthClass }} divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                                <caption class="sr-only">Vista previa de {{ $reportTitle }}</caption>
                                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-950 dark:text-slate-300">
                                    <tr>
                                        @foreach ($columns as $column)
                                            <th scope="col" class="whitespace-nowrap px-4 py-3">{{ $column }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-200">
                                    @foreach ($rows as $row)
                                        <tr class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/60">
                                            @foreach ($row as $columnIndex => $value)
                                                @php($cellWidthClass = in_array($columnIndex, $nowrapColumns, true) ? 'whitespace-nowrap' : 'max-w-xs')
                                                @if ($columnIndex === 0)
                                                    <th scope="row" data-label="{{ $columns[$columnIndex] }}" class="{{ $cellWidthClass }} px-4 py-3 font-medium text-slate-900 dark:text-slate-100">
                                                        {{ is_float($value) ? number_format($value, 4, '.', ',') : $value }}
                                                    </th>
                                                @else
                                                    <td data-label="{{ $columns[$columnIndex] }}" class="{{ $cellWidthClass }} px-4 py-3 {{ $reportType === 'company_products' && $columnIndex === 4 ? 'text-right tabular-nums' : '' }}">
                                                        {{ is_float($value) ? number_format($value, 4, '.', ',') : $value }}
                                                    </td>
                                                @endif
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if ($records->hasPages())
                    <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
                        {{ $records->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
</x-filament-panels::page>

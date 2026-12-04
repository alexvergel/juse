<x-filament-widgets::widget>
    <x-filament::section class="juse-quick-actions">
        <div class="flex flex-col gap-1">
            <h2 class="text-lg font-semibold text-slate-950 dark:text-white">Accesos rápidos</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">Continúa con una tarea frecuente.</p>
        </div>

        <div class="mt-5 grid gap-3">
            @can('create', \App\Models\Valuation::class)
                <a href="{{ \App\Filament\Resources\Valuations\ValuationResource::getUrl('create') }}" class="juse-action-card">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-400/10 dark:text-teal-300">
                        <x-filament::icon icon="heroicon-o-calculator" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block font-semibold text-slate-900 dark:text-white">Nueva valorización</span>
                        <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">Calcular y guardar productos</span>
                    </span>
                    <x-filament::icon icon="heroicon-o-arrow-up-right" class="ml-auto size-4 text-slate-400" />
                </a>
            @endcan

            @can('viewAny', \App\Models\Quotation::class)
                <a href="{{ \App\Filament\Resources\Quotations\QuotationResource::getUrl('index') }}" class="juse-action-card">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-400/10 dark:text-amber-300">
                        <x-filament::icon icon="heroicon-o-document-text" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block font-semibold text-slate-900 dark:text-white">Cotizaciones</span>
                        <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">Consultar y descargar documentos</span>
                    </span>
                    <x-filament::icon icon="heroicon-o-arrow-up-right" class="ml-auto size-4 text-slate-400" />
                </a>
            @endcan

            @can('viewAny', \App\Models\CompanyClient::class)
                <a href="{{ \App\Filament\Resources\CompanyClients\CompanyClientResource::getUrl('index') }}" class="juse-action-card">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-700 dark:bg-sky-400/10 dark:text-sky-300">
                        <x-filament::icon icon="heroicon-o-user-group" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block font-semibold text-slate-900 dark:text-white">Clientes</span>
                        <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">Datos de cotización por empresa</span>
                    </span>
                    <x-filament::icon icon="heroicon-o-arrow-up-right" class="ml-auto size-4 text-slate-400" />
                </a>
            @endcan

            @can('viewAny', \App\Models\CompanyProduct::class)
                <a href="{{ \App\Filament\Resources\CompanyProducts\CompanyProductResource::getUrl('index') }}" class="juse-action-card">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-700 dark:bg-violet-400/10 dark:text-violet-300">
                        <x-filament::icon icon="heroicon-o-cube" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="block font-semibold text-slate-900 dark:text-white">Catálogo por empresa</span>
                        <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">Precios y productos habilitados</span>
                    </span>
                    <x-filament::icon icon="heroicon-o-arrow-up-right" class="ml-auto size-4 text-slate-400" />
                </a>
            @endcan
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

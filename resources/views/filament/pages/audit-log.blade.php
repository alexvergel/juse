<x-filament-panels::page>
    <section class="fi-section rounded-xl border p-5">
        <h2 class="text-base font-semibold text-slate-950 dark:text-white">Auditoría</h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            Consulta las operaciones registradas desde Configuración.
        </p>
        <a
            href="{{ \App\Filament\Pages\GlobalQuotationSettings::getUrl() }}#auditoria"
            class="fi-btn fi-btn-color-primary mt-4 inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold"
        >
            Abrir Auditoría
        </a>
    </section>
</x-filament-panels::page>

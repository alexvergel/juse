<x-filament-widgets::widget>
    <div class="flex flex-col gap-3">
        <h2 class="text-sm font-medium text-slate-700 dark:text-slate-300">Rubros</h2>

        <nav aria-label="Rubros del catálogo" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5">
            @foreach ($categories as $category)
                @php($isSelected = $selectedRubro === $category['rubro'])

                <a
                    href="{{ $category['url'] }}"
                    wire:navigate
                    @if ($isSelected) aria-current="true" @endif
                    @class([
                        'flex min-h-24 flex-col justify-between rounded-xl border p-4 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2',
                        'border-primary-500 bg-primary-50 text-primary-950 dark:border-primary-400 dark:bg-primary-950/30 dark:text-white' => $isSelected,
                        'border-slate-200 bg-white text-slate-900 hover:border-primary-300 dark:border-white/10 dark:bg-gray-900 dark:text-white dark:hover:border-primary-700 dark:focus-visible:ring-offset-gray-950' => ! $isSelected,
                    ])
                >
                    <span class="text-sm font-semibold uppercase tracking-wide">{{ $category['label'] }}</span>
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        {{ number_format($category['count']) }} {{ $category['count'] === 1 ? 'registro' : 'registros' }}
                    </span>
                </a>
            @endforeach
        </nav>
    </div>
</x-filament-widgets::widget>

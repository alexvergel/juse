<x-filament-widgets::widget>
    <div class="flex flex-col gap-3">
        <h2 class="text-sm font-medium text-slate-700 dark:text-slate-300">Rubros</h2>

        <nav aria-label="Rubros del catálogo" class="master-product-rubros">
            @foreach ($categories as $category)
                @php($isSelected = $selectedRubro === $category['rubro'])

                <a
                    href="{{ $category['url'] }}"
                    wire:navigate
                    aria-label="{{ $category['label'] }}: {{ number_format($category['count']) }} {{ $category['count'] === 1 ? 'producto' : 'productos' }}"
                    @if ($isSelected) aria-current="true" @endif
                    @class([
                        'master-product-rubros__link',
                        'is-selected' => $isSelected,
                    ])
                >
                    <span class="master-product-rubros__label">{{ $category['label'] }}</span>
                    <span class="master-product-rubros__count">{{ number_format($category['count']) }}</span>
                </a>
            @endforeach
        </nav>
    </div>
</x-filament-widgets::widget>

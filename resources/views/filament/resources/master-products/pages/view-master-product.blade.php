@php
    $displayValue = static fn (mixed $value): string => filled($value) ? (string) $value : 'Sin registrar';

    $formatAmount = static fn (mixed $value): string => is_numeric($value)
        ? number_format((float) $value, 2, ',', '.')
        : 'Sin registrar';

    $isSparePart = $product->type === 'spare_part';
    $relatedProducts = $isSparePart ? $product->usedInMasterProducts : $product->spareParts;
    $relatedHeading = $isSparePart ? 'Productos asociados' : 'Repuestos asociados';
    $relatedEmptyState = $isSparePart
        ? 'No hay productos asociados.'
        : 'No hay repuestos asociados.';
    $rubroLabel = filled($product->rubro)
        ? (\App\Models\MasterProduct::RUBROS[$product->rubro] ?? $product->rubro)
        : 'Sin registrar';
    $priceLabel = is_numeric($product->price_pen)
        ? 'S/ '.\App\Support\Pen::format($product->price_pen)
        : 'Sin registrar';
    $imageUrl = filled($product->image_path)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path)
        : asset('images/product-placeholder.svg');
@endphp

<x-filament-panels::page>
    <div class="master-product-detail">
        <section class="master-product-detail__hero" aria-label="Resumen del producto">
            <img
                class="master-product-detail__image"
                src="{{ $imageUrl }}"
                alt="Imagen de referencia de {{ $displayValue($product->description) }}"
            >

            <div class="master-product-detail__identity">
                <div class="master-product-detail__badges">
                    <span class="master-product-detail__type">
                        {{ $isSparePart ? 'Repuesto' : 'Producto' }}
                    </span>
                    <span @class([
                        'master-product-detail__status',
                        'master-product-detail__status--active' => $product->is_active,
                        'master-product-detail__status--inactive' => ! $product->is_active,
                    ])>
                        {{ $product->is_active ? 'Activo' : 'Inactivo' }}
                    </span>
                </div>

                <p class="master-product-detail__code">
                    Código maestro {{ $displayValue($product->code) }}
                </p>

                <dl class="master-product-detail__facts">
                    <div>
                        <dt>Rubro</dt>
                        <dd>{{ $displayValue($rubroLabel) }}</dd>
                    </div>
                    <div>
                        <dt>Precio en soles</dt>
                        <dd>{{ $priceLabel }}</dd>
                    </div>
                    <div>
                        <dt>Unidad de medida</dt>
                        <dd>{{ $displayValue($product->unit_of_measure) }}</dd>
                    </div>
                    <div>
                        <dt>Peso unitario</dt>
                        <dd>{{ $formatAmount($product->unit_weight) }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <div class="master-product-detail__grid">
            <section class="master-product-detail__section" aria-labelledby="product-data-heading">
                <header class="master-product-detail__section-header">
                    <h2 id="product-data-heading">Datos del producto</h2>
                </header>

                <dl class="master-product-detail__fields">
                    <div class="master-product-detail__field master-product-detail__field--wide">
                        <dt>Descripción</dt>
                        <dd>{{ $displayValue($product->description) }}</dd>
                    </div>
                    <div class="master-product-detail__field">
                        <dt>Rubro</dt>
                        <dd>{{ $displayValue($rubroLabel) }}</dd>
                    </div>
                    <div class="master-product-detail__field">
                        <dt>Tipo de registro</dt>
                        <dd>{{ $isSparePart ? 'Repuesto' : 'Producto' }}</dd>
                    </div>
                    <div class="master-product-detail__field">
                        <dt>Código maestro</dt>
                        <dd>{{ $displayValue($product->code) }}</dd>
                    </div>
                    <div class="master-product-detail__field">
                        <dt>Estado</dt>
                        <dd>{{ $product->is_active ? 'Activo' : 'Inactivo' }}</dd>
                    </div>
                    <div class="master-product-detail__field">
                        <dt>Precio en soles (PEN)</dt>
                        <dd>{{ $priceLabel }}</dd>
                    </div>
                    <div class="master-product-detail__field">
                        <dt>Unidad de medida</dt>
                        <dd>{{ $displayValue($product->unit_of_measure) }}</dd>
                    </div>
                    <div class="master-product-detail__field">
                        <dt>Peso unitario</dt>
                        <dd>{{ $formatAmount($product->unit_weight) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="master-product-detail__section master-product-detail__section--accent" aria-labelledby="product-classification-heading">
                <header class="master-product-detail__section-header">
                    <h2 id="product-classification-heading">Clasificación</h2>
                </header>

                <dl class="master-product-detail__fields">
                    <div class="master-product-detail__field">
                        <dt>Familia</dt>
                        <dd>{{ $displayValue($product->family) }}</dd>
                    </div>
                    <div class="master-product-detail__field">
                        <dt>Subfamilia</dt>
                        <dd>{{ $displayValue($product->subfamily) }}</dd>
                    </div>
                    <div class="master-product-detail__field master-product-detail__field--wide">
                        <dt>Tipo de producto</dt>
                        <dd>{{ $displayValue($product->product_category) }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        <section class="master-product-detail__section master-product-detail__section--accent" aria-labelledby="product-related-heading">
            <header class="master-product-detail__section-header">
                <h2 id="product-related-heading">{{ $relatedHeading }}</h2>
            </header>

            @forelse ($relatedProducts as $relatedProduct)
                <dl class="master-product-detail__related">
                    <div>
                        <dt>Código maestro</dt>
                        <dd>{{ $displayValue($relatedProduct->code) }}</dd>
                    </div>
                    <div>
                        <dt>Descripción</dt>
                        <dd>{{ $displayValue($relatedProduct->description) }}</dd>
                    </div>
                </dl>
            @empty
                <p class="master-product-detail__empty">{{ $relatedEmptyState }}</p>
            @endforelse
        </section>
    </div>
</x-filament-panels::page>

@php
    $displayValue = static fn (mixed $value): string => filled($value) ? (string) $value : 'Sin registrar';

    $formatDate = static function (mixed $value): string {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('d/m/Y');
        }

        if (! is_string($value) || trim($value) === '') {
            return 'Sin registrar';
        }

        $value = trim($value);

        if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $matches) === 1
            && checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return sprintf('%02d/%02d/%04d', (int) $matches[3], (int) $matches[2], (int) $matches[1]);
        }

        return $value;
    };

    $normalizeColor = static fn (mixed $value): ?string => is_string($value)
        && preg_match('/\A#[\da-f]{6}\z/i', $value) === 1
            ? strtoupper($value)
            : null;

    $relativeLuminance = static function (string $color): float {
        $channels = array_map(static function (int $offset) use ($color): float {
            $channel = hexdec(substr($color, $offset, 2)) / 255;

            return $channel <= 0.04045
                ? $channel / 12.92
                : (($channel + 0.055) / 1.055) ** 2.4;
        }, [1, 3, 5]);

        return (0.2126 * $channels[0]) + (0.7152 * $channels[1]) + (0.0722 * $channels[2]);
    };

    $foregroundForColor = static fn (string $color): string => $relativeLuminance($color) > 0.179
        ? '#000000'
        : '#FFFFFF';

    $entityType = \App\Services\CompanyLegalEntityType::fromLegalName($company->legal_name);
    $entityTypeLabel = $entityType
        ? \App\Services\CompanyLegalEntityType::options()[$entityType->value]
        : 'Sin registrar';
    $representatives = array_values(array_filter(
        is_array($company->ruc_representatives) ? $company->ruc_representatives : [],
        static fn (mixed $representative): bool => is_array($representative),
    ));
    $primaryActivity = $company->primary_activity_number;
    $secondaryActivities = array_values(array_filter(
        \App\Services\CompanyActivityCatalog::numbers($company->activity_number),
        static fn (string $number): bool => $number !== (string) $primaryActivity,
    ));
    $primaryColor = $normalizeColor($company->primary_color);
    $secondaryColor = $normalizeColor($company->secondary_color);
    $effectivePrimaryColor = $primaryColor ?? '#19c5e8';
    $effectiveSecondaryColor = $secondaryColor ?? '#8b5cf6';
    $primaryForeground = $foregroundForColor($effectivePrimaryColor);
    $secondaryForeground = $foregroundForColor($effectiveSecondaryColor);
    $logoUrl = filled($company->logo_path)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($company->logo_path)
        : asset('images/company-placeholder.svg');
@endphp

<x-filament-panels::page>
    <div
        class="company-detail"
        style="--company-primary: {{ $effectivePrimaryColor }}; --company-primary-foreground: {{ $primaryForeground }}; --company-secondary: {{ $effectiveSecondaryColor }}; --company-secondary-foreground: {{ $secondaryForeground }}"
    >
        <section class="company-detail__hero" aria-label="Resumen de la empresa">
            <div class="company-detail__identity">
                <img
                    class="company-detail__logo"
                    src="{{ $logoUrl }}"
                    alt="Logo de {{ $displayValue($company->legal_name) }}"
                >

                <div class="company-detail__identity-content">
                    <div class="company-detail__badges">
                        <span class="company-detail__code">
                            Código {{ $displayValue($company->company_code) }}
                        </span>
                        <span @class([
                            'company-detail__status',
                            'company-detail__status--active' => $company->is_active,
                            'company-detail__status--inactive' => ! $company->is_active,
                        ])>
                            {{ $company->is_active ? 'Activa' : 'Inactiva' }}
                        </span>
                    </div>

                    <dl class="company-detail__identity-facts">
                        <div>
                            <dt>RUC</dt>
                            <dd>{{ $displayValue($company->tax_id) }}</dd>
                        </div>
                        <div>
                            <dt>Tipo societario</dt>
                            <dd>{{ $entityTypeLabel }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <dl class="company-detail__summary">
                <div>
                    <dt>Estado del contribuyente</dt>
                    <dd>{{ $displayValue($company->registry_status) }}</dd>
                </div>
                <div>
                    <dt>Condición del contribuyente</dt>
                    <dd>{{ $displayValue($company->tax_condition) }}</dd>
                </div>
                <div>
                    <dt>Ubigeo SUNAT</dt>
                    <dd>{{ $displayValue($company->sunat_ubigeo) }}</dd>
                </div>
                <div>
                    <dt>Número de trabajadores</dt>
                    <dd>{{ $displayValue($company->employee_count) }}</dd>
                </div>
            </dl>
        </section>

        <div class="company-detail__content-grid">
            <section class="company-detail__section" aria-labelledby="company-contact-heading">
                <header class="company-detail__section-header">
                    <h2 id="company-contact-heading">Datos registrales y contacto</h2>
                </header>

                <dl class="company-detail__fields">
                    <div class="company-detail__field company-detail__field--wide">
                        <dt>Domicilio fiscal</dt>
                        <dd>{{ $displayValue($company->fiscal_address) }}</dd>
                    </div>
                    <div class="company-detail__field company-detail__field--wide">
                        <dt>Dirección del local</dt>
                        <dd>{{ $displayValue($company->local_address) }}</dd>
                    </div>
                    <div class="company-detail__field">
                        <dt>Correo electrónico</dt>
                        <dd>{{ $displayValue($company->email) }}</dd>
                    </div>
                    <div class="company-detail__field">
                        <dt>Teléfono</dt>
                        <dd>{{ $displayValue($company->phone) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="company-detail__section company-detail__section--secondary" aria-labelledby="company-quote-heading">
                <header class="company-detail__section-header">
                    <h2 id="company-quote-heading">Identidad visual y cotización</h2>
                </header>

                <dl class="company-detail__fields company-detail__fields--compact">
                    <div class="company-detail__field">
                        <dt>Color principal</dt>
                        <dd class="company-detail__color-value">
                            @if ($primaryColor)
                                <span class="company-detail__color-swatch" style="background-color: {{ $primaryColor }}"></span>
                                <span>{{ $primaryColor }}</span>
                            @else
                                Sin registrar
                            @endif
                        </dd>
                    </div>
                    <div class="company-detail__field">
                        <dt>Color secundario</dt>
                        <dd class="company-detail__color-value">
                            @if ($secondaryColor)
                                <span class="company-detail__color-swatch" style="background-color: {{ $secondaryColor }}"></span>
                                <span>{{ $secondaryColor }}</span>
                            @else
                                Sin registrar
                            @endif
                        </dd>
                    </div>
                    <div class="company-detail__field">
                        <dt>Formato de cotización</dt>
                        <dd>{{ $displayValue($company->quotation_layout) }}</dd>
                    </div>
                    <div class="company-detail__field">
                        <dt>Tasa de impuesto</dt>
                        <dd>
                            {{ $company->tax_rate !== null ? number_format((float) $company->tax_rate, 2, '.', '').'%' : 'Sin registrar' }}
                        </dd>
                    </div>
                    <div class="company-detail__field">
                        <dt>Bloqueo de productos</dt>
                        <dd>
                            @if ($company->product_block_days !== null)
                                {{ $company->product_block_days }} {{ (int) $company->product_block_days === 1 ? 'día' : 'días' }}
                            @else
                                Sin registrar
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        <section class="company-detail__section" aria-labelledby="company-people-heading">
            <header class="company-detail__section-header">
                <h2 id="company-people-heading">Personas relacionadas</h2>
            </header>

            <div class="company-detail__subsection">
                <h3>Representantes legales</h3>

                @if (count($representatives) > 0)
                    <div class="company-detail__representatives">
                        @foreach ($representatives as $representative)
                            <dl class="company-detail__representative">
                                <div>
                                    <dt>DNI</dt>
                                    <dd>{{ $displayValue(data_get($representative, 'numero_de_documento')) }}</dd>
                                </div>
                                <div>
                                    <dt>Nombre</dt>
                                    <dd>{{ $displayValue(data_get($representative, 'nombre')) }}</dd>
                                </div>
                                <div>
                                    <dt>Cargo</dt>
                                    <dd>{{ $displayValue(data_get($representative, 'cargo')) }}</dd>
                                </div>
                                <div>
                                    <dt>Vigente desde</dt>
                                    <dd>{{ $formatDate(data_get($representative, 'fecha_desde')) }}</dd>
                                </div>
                            </dl>
                        @endforeach
                    </div>
                @else
                    <p class="company-detail__empty">No hay representantes legales registrados.</p>
                @endif
            </div>

            <div class="company-detail__subsection">
                <h3>Responsables</h3>

                <div class="company-detail__responsibles">
                    @foreach ([
                        [
                            'title' => 'Encargado de ventas',
                            'name' => $company->sales_contact,
                            'dni' => $company->sales_contact_dni,
                            'date' => $company->sales_contact_hired_at,
                        ],
                        [
                            'title' => 'Encargado de almacén',
                            'name' => $company->warehouse_contact,
                            'dni' => $company->warehouse_contact_dni,
                            'date' => $company->warehouse_contact_hired_at,
                        ],
                        [
                            'title' => 'Jefe de almacén',
                            'name' => $company->warehouse_manager,
                            'dni' => $company->warehouse_manager_dni,
                            'date' => $company->warehouse_manager_hired_at,
                        ],
                    ] as $responsible)
                        <article class="company-detail__responsible">
                            <h4>{{ $responsible['title'] }}</h4>
                            <dl>
                                <div>
                                    <dt>Nombre</dt>
                                    <dd>{{ $displayValue($responsible['name']) }}</dd>
                                </div>
                                <div>
                                    <dt>DNI</dt>
                                    <dd>{{ $displayValue($responsible['dni']) }}</dd>
                                </div>
                                <div>
                                    <dt>Vigente desde</dt>
                                    <dd>{{ $formatDate($responsible['date']) }}</dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="company-detail__section company-detail__section--secondary" aria-labelledby="company-activity-heading">
            <header class="company-detail__section-header">
                <h2 id="company-activity-heading">Actividad y facturación</h2>
            </header>

            <dl class="company-detail__activity-summary">
                <div>
                    <dt>Actividad principal</dt>
                    <dd>
                        @if (filled($primaryActivity))
                            <span class="company-detail__activity-chip company-detail__activity-chip--primary">{{ $primaryActivity }}</span>
                        @else
                            Sin registrar
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Actividades secundarias</dt>
                    <dd class="company-detail__activity-chips">
                        @forelse ($secondaryActivities as $activity)
                            <span class="company-detail__activity-chip company-detail__activity-chip--secondary">{{ $activity }}</span>
                        @empty
                            <span>Sin registrar</span>
                        @endforelse
                    </dd>
                </div>
                <div>
                    <dt>Inicio de facturación</dt>
                    <dd>{{ $formatDate($company->invoice_start_date) }}</dd>
                </div>
            </dl>

            <dl class="company-detail__activity-notes">
                <div>
                    <dt>Detalle de la actividad</dt>
                    <dd>{{ $displayValue($company->activity_detail) }}</dd>
                </div>
                <div>
                    <dt>Observación</dt>
                    <dd>{{ $displayValue($company->observation) }}</dd>
                </div>
            </dl>
        </section>
    </div>
</x-filament-panels::page>

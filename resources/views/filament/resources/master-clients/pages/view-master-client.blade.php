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

    $logoUrl = filled($client->logo_path)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($client->logo_path)
        : asset('images/client-placeholder.svg');
@endphp

<x-filament-panels::page>
    <div class="master-client-detail">
        <section class="master-client-detail__hero" aria-label="Resumen del cliente">
            <img
                class="master-client-detail__logo"
                src="{{ $logoUrl }}"
                alt="Logo de {{ $displayValue($client->legal_name) }}"
            >

            <div class="master-client-detail__identity">
                <div class="master-client-detail__badges">
                    <span class="master-client-detail__code">
                        Código {{ $displayValue($client->client_code) }}
                    </span>
                    <span @class([
                        'master-client-detail__status',
                        'master-client-detail__status--active' => $client->status === \App\Models\MasterClient::STATUS_ACTIVE,
                        'master-client-detail__status--review' => $client->status === \App\Models\MasterClient::STATUS_REVIEW,
                        'master-client-detail__status--inactive' => $client->status === \App\Models\MasterClient::STATUS_INACTIVE,
                    ])>
                        {{ \App\Models\MasterClient::statusLabel($client->status) }}
                    </span>
                </div>

                <dl class="master-client-detail__facts">
                    <div>
                        <dt>RUC</dt>
                        <dd>{{ $displayValue($client->tax_id) }}</dd>
                    </div>
                    <div>
                        <dt>DNI</dt>
                        <dd>{{ $displayValue($client->dni) }}</dd>
                    </div>
                    <div>
                        <dt>Celular</dt>
                        <dd>{{ $displayValue($client->phone) }}</dd>
                    </div>
                    <div>
                        <dt>Correo</dt>
                        <dd>{{ $displayValue($client->email) }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <div class="master-client-detail__grid">
            <section class="master-client-detail__section" aria-labelledby="client-registration-heading">
                <header class="master-client-detail__section-header">
                    <h2 id="client-registration-heading">Datos registrales y contacto</h2>
                </header>

                <dl class="master-client-detail__fields">
                    <div class="master-client-detail__field master-client-detail__field--wide">
                        <dt>Domicilio fiscal</dt>
                        <dd>{{ $displayValue($client->fiscal_address) }}</dd>
                    </div>
                    <div class="master-client-detail__field">
                        <dt>RUC</dt>
                        <dd>{{ $displayValue($client->tax_id) }}</dd>
                    </div>
                    <div class="master-client-detail__field">
                        <dt>DNI</dt>
                        <dd>{{ $displayValue($client->dni) }}</dd>
                    </div>
                    <div class="master-client-detail__field">
                        <dt>Celular</dt>
                        <dd>{{ $displayValue($client->phone) }}</dd>
                    </div>
                    <div class="master-client-detail__field">
                        <dt>Correo</dt>
                        <dd>{{ $displayValue($client->email) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="master-client-detail__section master-client-detail__section--accent" aria-labelledby="client-activity-heading">
                <header class="master-client-detail__section-header">
                    <h2 id="client-activity-heading">Actividad y situación en padrones</h2>
                </header>

                <dl class="master-client-detail__fields">
                    <div class="master-client-detail__field">
                        <dt>Número de trabajadores</dt>
                        <dd>{{ $displayValue($client->employee_count) }}</dd>
                    </div>
                    <div class="master-client-detail__field">
                        <dt>REINFO</dt>
                        <dd>{{ $displayValue($client->reinfo) }}</dd>
                    </div>
                    <div class="master-client-detail__field master-client-detail__field--wide">
                        <dt>Estado en padrones</dt>
                        <dd>{{ $displayValue($client->tax_registry_status) }}</dd>
                    </div>
                    <div class="master-client-detail__field master-client-detail__field--wide">
                        <dt>Actividad primaria</dt>
                        <dd>{{ $displayValue($client->primary_activity) }}</dd>
                    </div>
                    <div class="master-client-detail__field master-client-detail__field--wide">
                        <dt>Actividad secundaria</dt>
                        <dd>{{ $displayValue($client->secondary_activity) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="master-client-detail__section" aria-labelledby="client-operation-heading">
                <header class="master-client-detail__section-header">
                    <h2 id="client-operation-heading">Direcciones y operación</h2>
                </header>

                <dl class="master-client-detail__fields">
                    <div class="master-client-detail__field master-client-detail__field--wide">
                        <dt>Sede productiva</dt>
                        <dd>{{ $displayValue($client->productive_site_address) }}</dd>
                    </div>
                    <div class="master-client-detail__field master-client-detail__field--wide">
                        <dt>Depósito</dt>
                        <dd>{{ $displayValue($client->deposit_address) }}</dd>
                    </div>
                    <div class="master-client-detail__field">
                        <dt>Factura y documentos</dt>
                        <dd>{{ $displayValue($client->invoice_documents) }}</dd>
                    </div>
                    <div class="master-client-detail__field">
                        <dt>GRR</dt>
                        <dd>{{ $displayValue($client->grr) }}</dd>
                    </div>
                    <div class="master-client-detail__field master-client-detail__field--wide">
                        <dt>Transporte asumido por</dt>
                        <dd>{{ $displayValue($client->transport_assumed_by) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="master-client-detail__section master-client-detail__section--accent" aria-labelledby="client-responsible-heading">
                <header class="master-client-detail__section-header">
                    <h2 id="client-responsible-heading">Responsables y seguimiento</h2>
                </header>

                <dl class="master-client-detail__fields">
                    <div class="master-client-detail__field">
                        <dt>Solicitante / área</dt>
                        <dd>{{ $displayValue($client->requester_area) }}</dd>
                    </div>
                    <div class="master-client-detail__field">
                        <dt>Encargado</dt>
                        <dd>{{ $displayValue($client->contact_person) }}</dd>
                    </div>
                    <div class="master-client-detail__field">
                        <dt>DNI del encargado</dt>
                        <dd>{{ $displayValue($client->contact_person_dni) }}</dd>
                    </div>
                    <div class="master-client-detail__field">
                        <dt>Gerente</dt>
                        <dd>{{ $displayValue($client->manager) }}</dd>
                    </div>
                    <div class="master-client-detail__field">
                        <dt>Fecha de registro</dt>
                        <dd>{{ $formatDate($client->record_date) }}</dd>
                    </div>
                    <div class="master-client-detail__field master-client-detail__field--wide">
                        <dt>Observación</dt>
                        <dd>{{ $displayValue($client->notes) }}</dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>
</x-filament-panels::page>

<?php

namespace App\Actions\Quotations;

use App\Models\CompanyProduct;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Valuation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CreateQuotation
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, Valuation $valuation, array $data, ?Quotation $previous = null): Quotation
    {
        Gate::forUser($user)->authorize('view', $valuation);
        Gate::forUser($user)->authorize('create', [Quotation::class, $valuation->company]);

        $validated = Validator::make($data, [
            'issued_at' => ['sometimes', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'quotation_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('quotations', 'quotation_number')
                    ->where(fn ($query) => $query->where('company_id', $valuation->company_id)),
            ],
            'currency' => ['required', Rule::in(['PEN', 'USD'])],
            'payment_method' => ['required', 'string', 'max:100'],
            'validity_days' => ['nullable', 'integer', 'between:1,365'],
            'payment_due_days' => ['nullable', 'integer', 'between:0,365'],
            'delivery_term' => ['nullable', 'string', 'max:255'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'request_number' => ['nullable', 'string', 'max:100'],
            'delivery_responsible' => ['nullable', 'string', 'max:255'],
        ])->validate();

        return DB::transaction(function () use ($user, $valuation, $validated, $previous): Quotation {
            $valuation = Valuation::query()
                ->with(['company', 'items'])
                ->lockForUpdate()
                ->findOrFail($valuation->getKey());

            Gate::forUser($user)->authorize('view', $valuation);
            Gate::forUser($user)->authorize('create', [Quotation::class, $valuation->company]);

            if ($valuation->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'valuation' => 'No se puede cotizar una valorización sin productos.',
                ]);
            }

            if ($valuation->items->count() > 20) {
                throw ValidationException::withMessages([
                    'valuation' => 'El formato de cotización admite hasta 20 productos.',
                ]);
            }

            if ($previous === null && $valuation->quotations()->exists()) {
                throw ValidationException::withMessages([
                    'valuation' => 'Esta valorización ya tiene una cotización registrada. Crea una nueva versión desde su detalle.',
                ]);
            }

            $company = $valuation->company;
            $deliveryAddress = filled($validated['delivery_address'] ?? null)
                ? trim($validated['delivery_address'])
                : $valuation->client_delivery_address;

            if ($previous) {
                $previous = Quotation::query()->where('valuation_id', $valuation->id)
                    ->where('company_id', $company->id)->lockForUpdate()->findOrFail($previous->id);
                Gate::forUser($user)->authorize('view', $previous);
                if ($previous->status === 'approved' || $previous->series()->first()->id !== $previous->id) {
                    throw ValidationException::withMessages(['quotation_number' => 'Solo puedes revisar la última versión sin aprobar.']);
                }

                if (in_array($previous->commercialStatus(), Quotation::OPEN, true)) {
                    $previous->update(['status' => 'replaced']);
                    $previous->events()->create(['user_id' => $user->id, 'status' => 'replaced']);
                }
            }

            // Serializar el reinicio del bloqueo con las valorizaciones de los mismos productos.
            CompanyProduct::query()->whereIn('id', $valuation->items->pluck('company_product_id'))
                ->orderBy('id')->lockForUpdate()->get(['id']);

            $issued = now();
            if (isset($validated['issued_at'])) {
                $issued->setDateFrom($validated['issued_at']);
            }
            $quotation = Quotation::query()->create([
                'series_id' => $previous ? ($previous->series_id ?? $previous->id) : null,
                'version' => ($previous?->version ?? 0) + 1,
                'status' => 'draft',
                'expires_on' => isset($validated['validity_days']) ? $issued->copy()->addDays((int) $validated['validity_days']) : null,
                'company_id' => $company->id,
                'valuation_id' => $valuation->id,
                'created_by' => $user->id,
                'quotation_number' => trim($validated['quotation_number']),
                'currency' => $validated['currency'],
                'payment_method' => trim($validated['payment_method']),
                'validity_days' => $validated['validity_days'] ?? null,
                'payment_due_days' => $validated['payment_due_days'] ?? null,
                'delivery_term' => filled($validated['delivery_term'] ?? null)
                    ? trim($validated['delivery_term'])
                    : null,
                'delivery_address' => $deliveryAddress,
                'request_number' => filled($validated['request_number'] ?? null)
                    ? trim($validated['request_number'])
                    : null,
                'delivery_responsible' => filled($validated['delivery_responsible'] ?? null)
                    ? trim($validated['delivery_responsible'])
                    : null,
                'issuer_name' => $company->legal_name,
                'issuer_tax_id' => $company->tax_id,
                'issuer_fiscal_address' => $company->fiscal_address,
                'issuer_email' => $company->email,
                'issuer_phone' => $company->phone,
                'issuer_logo_path' => $company->logo_path,
                'issuer_primary_color' => $this->validHexColor($company->primary_color),
                'issuer_secondary_color' => $this->validHexColor($company->secondary_color),
                'issuer_layout' => $company->quotation_layout,
                'issued_at' => $issued,
            ]);

            $quotation->events()->create(['user_id' => $user->id, 'status' => 'draft']);

            return $quotation;
        });
    }

    private function validHexColor(?string $color): ?string
    {
        return is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/D', $color) === 1
            ? $color
            : null;
    }
}

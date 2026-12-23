<?php

namespace App\Actions\Quotations;

use App\Models\Quotation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ChangeQuotationStatus
{
    public function handle(User $user, Quotation $record, string $status, ?string $note = null): void
    {
        DB::transaction(function () use ($user, $record, $status, $note) {
            $quotation = Quotation::query()->lockForUpdate()->findOrFail($record->id);
            Gate::forUser($user)->authorize('view', $quotation);
            Gate::forUser($user)->authorize('create', [Quotation::class, $quotation->company]);

            if (! isset($quotation->transitions()[$status])) {
                throw ValidationException::withMessages(['status' => 'Este cambio ya no está disponible. Actualiza la página.']);
            }
            if ($status === 'rejected' && blank($note)) {
                throw ValidationException::withMessages(['note' => 'Indica el motivo del rechazo.']);
            }

            $quotation->update(['status' => $status]);
            $quotation->events()->create(['user_id' => $user->id, 'status' => $status, 'note' => $note]);
        });
    }
}

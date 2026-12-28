<?php

namespace App\Actions;

use App\Models\Company;
use App\Models\MarketingAssetLink;
use App\Models\MarketingLinkChange;
use App\Models\MasterClient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveMarketingLinks
{
    public function handle(Company|MasterClient $record, User $user, array $original, array $data, bool $canDelete, ?int $restoredFrom = null): void
    {
        $fields = $record instanceof MasterClient ? MarketingAssetLink::CLIENT_FIELDS : MarketingAssetLink::COMPANY_FIELDS;

        DB::transaction(function () use ($record, $fields, $user, $original, $data, $canDelete, $restoredFrom): void {
            // Serializa también la primera edición, cuando aún no existe la fila de enlaces.
            $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            $links = $record->marketingAssetLinks()->lockForUpdate()->first() ?? $record->marketingAssetLinks()->make();
            $changes = [];
            $errors = [];

            foreach ([...array_keys($fields), 'notes'] as $field) {
                $before = trim((string) ($original[$field] ?? ''));
                $value = trim((string) ($data[$field] ?? ''));
                $current = trim((string) $links->$field);
                if ($value === $before) {
                    continue;
                }

                if ($field !== 'notes' && $value !== '') {
                    $value = $this->normalizeUrl($value);
                    if ($value === null) {
                        $errors[$field] = 'Ingresa una dirección web válida de hasta 500 caracteres, por ejemplo https://ejemplo.com/logo.';

                        continue;
                    }
                }

                if ($value === $current) {
                    continue;
                }
                if ($current !== $before) {
                    $errors[$field] = 'Otra persona modificó este campo. Copia tu cambio y vuelve a abrir la ficha para revisar la versión actual.';
                } elseif ($field !== 'notes' && $value === '' && ! $canDelete) {
                    $errors[$field] = 'Tu rol no permite eliminar enlaces.';
                } else {
                    $changes[$field] = $value === '' ? null : $value;
                }
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            if ($changes !== []) {
                $entries = [];
                foreach ($changes as $field => $value) {
                    $entries[] = [
                        'linkable_type' => $record->getMorphClass(),
                        'linkable_id' => $record->getKey(),
                        'field' => $field,
                        'previous_value' => $links->$field,
                        'new_value' => $value,
                        'user_id' => $user->getKey(),
                        'restored_from_id' => $restoredFrom,
                        'created_at' => now(),
                    ];
                }
                MarketingLinkChange::insert($entries);
            }

            $hadLinks = $links->filledLinks($fields) !== [];
            $links->fill($changes);
            if ($links->filledLinks($fields) === []) {
                if (! $hadLinks) {
                    throw ValidationException::withMessages(['logo_url' => 'Agrega al menos un enlace antes de guardar.']);
                }
                if (blank($links->notes)) {
                    $links->delete();

                    return;
                }
            }

            if ($changes !== []) {
                $links->changed_fields = array_keys($changes);
                $links->updated_by = $user->id;
                $links->save();
            }
        });
    }

    private function normalizeUrl(string $value): ?string
    {
        if (! preg_match('#^https?://#i', $value)) {
            $value = 'https://'.$value;
        }

        if (strlen($value) > 500 || str_contains($value, '\\') || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($value);
        if (isset($parts['user']) || ! str_contains($parts['host'] ?? '', '.')) {
            return null;
        }

        return $value;
    }
}

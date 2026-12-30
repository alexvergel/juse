<?php

namespace App\Actions;

use App\Models\Company;
use App\Models\MarketingAssetLink;
use App\Models\MarketingLinkChange;
use App\Models\MasterClient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddMarketingComment
{
    public function reply(Company|MasterClient $record, User $user, int $threadId, string $body): MarketingLinkChange
    {
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > 1000) {
            throw ValidationException::withMessages(['body' => 'Escribe una respuesta de hasta 1 000 caracteres.']);
        }

        return DB::transaction(function () use ($record, $user, $threadId, $body): MarketingLinkChange {
            $thread = MarketingLinkChange::forTarget($record)->threads()->lockForUpdate()->findOrFail($threadId);
            if ($thread->isResolved()) {
                throw ValidationException::withMessages(['body' => 'El comentario ya está resuelto. Reábrelo para responder.']);
            }

            return $thread->replies()->create([
                'type' => 'comment',
                'linkable_type' => $record->getMorphClass(),
                'linkable_id' => $record->getKey(),
                'field' => $thread->field,
                'body' => $body,
                'user_id' => $user->getKey(),
            ]);
        });
    }

    public function handle(Company|MasterClient $record, User $user, string $field, string $body): MarketingLinkChange
    {
        $fields = $record instanceof MasterClient
            ? MarketingAssetLink::CLIENT_FIELDS
            : MarketingAssetLink::COMPANY_FIELDS;

        if (! array_key_exists($field, $fields)) {
            throw ValidationException::withMessages([
                'field' => 'El recurso seleccionado no es válido para este registro.',
            ]);
        }

        $body = trim($body);

        if (mb_strlen($body) < 10) {
            throw ValidationException::withMessages([
                'body' => 'El comentario debe tener al menos 10 caracteres.',
            ]);
        }

        if (mb_strlen($body) > 1000) {
            throw ValidationException::withMessages([
                'body' => 'El comentario no puede superar los 1 000 caracteres.',
            ]);
        }

        return MarketingLinkChange::create([
            'type' => 'comment',
            'linkable_type' => $record->getMorphClass(),
            'linkable_id' => $record->getKey(),
            'field' => $field,
            'previous_value' => null,
            'new_value' => null,
            'body' => $body,
            'user_id' => $user->getKey(),
        ]);
    }
}

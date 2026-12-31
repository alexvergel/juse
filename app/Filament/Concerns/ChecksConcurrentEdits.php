<?php

namespace App\Filament\Concerns;

use App\Models\Area;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

trait ChecksConcurrentEdits
{
    #[Locked]
    public ?string $loadedEditVersion = null;

    #[Unexposed]
    public function hasDatabaseTransactions(): bool
    {
        return true;
    }

    protected function beforeFill(): void
    {
        $this->loadedEditVersion = $this->editVersion($this->getRecord());
    }

    protected function beforeValidate(): void
    {
        // Filament ya abrió la transacción. Bloquear antes de validar o sincronizar relaciones.
        $record = $this->getRecord();
        $fresh = $record->newQuery()->lockForUpdate()->find($record->getKey());

        if ($fresh && $this->loadedEditVersion === $this->editVersion($fresh, true)) {
            return;
        }

        Notification::make()
            ->title('Registro modificado por otro usuario')
            ->body('El registro cambió o fue eliminado. Recarga la página y revisa la versión actual antes de guardar.')
            ->danger()
            ->persistent()
            ->send();

        $this->halt(shouldRollbackDatabaseTransaction: true);
    }

    protected function afterSave(): void
    {
        $this->loadedEditVersion = $this->editVersion($this->getRecord()->refresh(), true);
    }

    private function editVersion(Model $record, bool $lock = false): string
    {
        $attributes = $record->getRawOriginal();
        unset($attributes['users_count']);
        ksort($attributes);

        // Los cambios en tablas intermedias no siempre actualizan updated_at.
        $relation = match (true) {
            $record instanceof Role => $record->permissions(),
            $record instanceof User => $record->roles(),
            $record instanceof MasterProduct => $record->spareParts(),
            $record instanceof Area => $record->companies(),
            default => null,
        };

        $ids = [];
        if ($relation) {
            $column = $relation->getRelatedPivotKeyName();
            $query = $relation->newPivotQuery()->orderBy($column);
            if ($lock) {
                $query->lockForUpdate();
            }
            $ids = $query->pluck($column)->all();
        }

        return hash_hmac('sha256', serialize([$record->getTable(), $attributes, $ids]), config('app.key'));
    }
}

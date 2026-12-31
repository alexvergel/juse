<?php

namespace App\Filament\Resources\Valuations\Pages;

use App\Actions\Valuations\SaveValuation as SaveValuationAction;
use App\Filament\Resources\Valuations\Schemas\ValuationFormQueries;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\QuotationSetting;
use App\Models\User;
use App\Models\Valuation;
use App\Models\ValuationDraft;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class CreateValuation extends CreateRecord
{
    protected static string $resource = ValuationResource::class;

    public static bool $formActionsAreSticky = true;

    #[Locked]
    public ?string $draftId = null;

    #[Locked]
    public int $revision = 0;

    #[Locked]
    public ?string $savedAt = null;

    #[Locked]
    public bool $conflict = false;

    private ?array $original = null;

    protected function getHeaderActions(): array
    {
        return [
            DraftPicker::make(),
            Action::make('saveDraft')->label('Guardar borrador')->color('gray')
                ->visible(fn () => filled($this->data['company_id'] ?? null) && ! $this->conflict)
                ->action(function () {
                    $this->original = null;
                }),
        ];
    }

    protected function hasUnsavedDataChangesAlert(): bool
    {
        return true;
    }

    protected function afterFill(): void
    {
        $user = auth()->user();
        if (! request()->isMethod('GET')) {
            $this->original = $this->data;

            return;
        }
        if ($id = request()->query('borrador')) {
            abort_unless(is_string($id), 404);
            $draft = ValuationDraft::ownedBy($user)->findOrFail($id);
            $this->draftId = $draft->id;
            $this->revision = $draft->revision;
            $this->savedAt = $draft->updated_at->format('H:i:s');
            $this->form->fill(['valued_at' => today()->toDateString(), ...$draft->payload, 'exchange_rate' => QuotationSetting::current()->exchange_rate]);
        } elseif ($source = request()->integer('duplicar')) {
            $valuation = Valuation::query()->visibleTo($user)->findOrFail($source);
            abort_unless($user->hasCompanyPermission($valuation->company, 'valuations.create'), 403);
            $items = [];
            foreach ($valuation->items()->with('masterProduct')->orderBy('id')->get() as $line) {
                $product = $line->masterProduct;
                $item = ['company_product_id' => $line->company_product_id, 'quantity' => $line->quantity];
                if ($product->type === 'spare_part') {
                    abort_if(empty($items), 422);
                    $items[array_key_last($items)]['spare_parts'][] = $item;
                } else {
                    $items[] = $item + ['rubro' => $product->rubro, 'product_category' => $product->product_category ?: '__sin_clasificar__', 'spare_parts' => []];
                }
            }

            $this->form->fill([
                'valued_at' => today()->toDateString(),
                'company_id' => $valuation->company_id,
                'company_client_id' => $valuation->company_client_id,
                'exchange_rate' => QuotationSetting::current()->exchange_rate,
                'items' => $items,
            ]);
            Notification::make()->title('Copia editable con precios y tipo de cambio actuales')->body('Revisa la disponibilidad y los bloqueos antes de guardar.')->info()->send();
        }
        $this->original = $this->data;
    }

    #[Unexposed]
    public function hydrate(): void
    {
        parent::hydrate();
        $this->original = $this->data;
    }

    public function rendering(): void
    {
        if (empty($this->data['company_id'])) {
            $this->draftId = $this->savedAt = null;
            $this->revision = 0;

            return;
        }
        ValuationFormQueries::current()->prepare($this->data);

        if ($this->original === $this->data || $this->conflict || $this->record) {
            return;
        }

        $user = auth()->user();
        $id = (int) $this->data['company_id'];
        abort_unless($user->accessibleCompanies(['valuations.create'])->whereKey($id)->exists(), 403);
        $fields = ['company_id' => $id, 'payload' => Arr::only($this->data, ['company_id', 'company_client_id', 'valued_at', 'items'])];
        if ($this->draftId && (int) ($this->original['company_id'] ?? $id) !== $id) {
            $this->draftId = null;
            $this->revision = 0;
        }
        if ($this->draftId) {
            $updated = ValuationDraft::ownedBy($user)->whereKey($this->draftId)
                ->where('revision', $this->revision)
                ->update(['revision' => $this->revision + 1, 'company_id' => $id, 'payload' => (new ValuationDraft($fields))->getAttributes()['payload']]);
            if (! $updated) {
                $this->conflict = true;

                return;
            }
        } else {
            $this->draftId = ValuationDraft::create($fields + ['user_id' => $user->id])->id;
        }

        $this->rememberData();
        $this->revision++;
        $this->savedAt = now()->format('H:i:s');
    }

    public function getSubheading(): ?string
    {
        if ($this->conflict) {
            return 'El borrador cambió en otra pestaña o se eliminó. Vuelve a abrirlo desde Mis borradores.';
        }

        return $this->savedAt ? 'Borrador guardado a las '.$this->savedAt.' · Puedes retomarlo en Mis borradores.'
            : 'El borrador se guardará automáticamente al seleccionar la empresa y completar los datos.';
    }

    public function getTitle(): string
    {
        return 'Nueva valorización';
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()
            ->label('Guardar valorización');
    }

    protected function handleRecordCreation(array $data): Model
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $data['exchange_rate'] = QuotationSetting::current()->exchange_rate;

        return DB::transaction(function () use ($user, $data) {
            if ($this->draftId && ! ValuationDraft::ownedBy($user)->whereKey($this->draftId)
                ->where('revision', $this->revision)->delete()) {
                throw ValidationException::withMessages(['data.company_id' => 'Este borrador cambió o ya se guardó. Vuelve a abrirlo.']);
            }

            try {
                return app(SaveValuationAction::class)->handle($user, $data);
            } catch (ValidationException $exception) {
                // Filament conserva claves de fila en el formulario y entrega listas al guardar.
                $errors = [];
                foreach ($exception->errors() as $path => $messages) {
                    $keys = explode('.', $path);
                    $state = $this->data;
                    foreach ($keys as $index => $key) {
                        if (ctype_digit($key) && is_array($state)) {
                            $keys[$index] = array_keys($state)[(int) $key] ?? $key;
                        }
                        $state = $state[$keys[$index]] ?? null;
                    }
                    $errors['data.'.implode('.', $keys)] = $messages;
                }

                throw ValidationException::withMessages($errors);
            }
        });
    }

    protected function afterCreate(): void
    {
        $this->draftId = $this->savedAt = null;
        $this->revision = 0;
        $this->original = $this->data;
    }
}

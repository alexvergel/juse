<?php

namespace App\Filament\Marketing\Pages\Concerns;

use App\Actions\SaveMarketingLinks;
use App\Filament\Resources\Companies\Schemas\CompanyForm;
use App\Filament\Resources\MasterClients\Schemas\MasterClientForm;
use App\Models\Company;
use App\Models\MarketingAssetLink;
use App\Models\MasterClient;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

trait InteractsWithMarketingLinks
{
    use HasMarketingHistory;
    use WithPagination;

    #[Locked]
    public string $editingName = '';

    #[Locked]
    public bool $canRemoveLinks = false;

    private function linkFields(): array
    {
        return static::TARGET === 'company' ? MarketingAssetLink::COMPANY_FIELDS : MarketingAssetLink::CLIENT_FIELDS;
    }

    #[Locked]
    public array $originalLinks = [];

    #[Locked]
    public ?int $editingId = null;

    #[Url(as: 'estado')]
    public string $linkStatus = '';

    #[Url(as: 'ficha')]
    public ?int $targetId = null;

    #[Url(as: 'recurso')]
    public string $resourceType = '';

    #[Url(as: 'orden')]
    public string $sortBy = 'nombre';

    #[Url(as: 'recientes')]
    public bool $recentOnly = false;

    public function updated(string $property): void
    {
        if ($property === 'resourceType' && $this->linkStatus !== 'sin') {
            $this->linkStatus = $this->resourceType === '' ? '' : 'con';
        }

        if (in_array($property, ['linkStatus', 'resourceType', 'sortBy', 'recentOnly', 'search', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function clearOverviewFilter(): void
    {
        $this->reset('targetId', 'linkStatus', 'resourceType', 'recentOnly', 'sortBy', 'search');
        $this->resetPage();
    }

    public string $search = '';

    public int $perPage = 15;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();
        $panel = Filament::getPanel('marketing', isStrict: false);

        return $user instanceof User
            && $panel !== null
            && $user->canAccessPanel($panel);
    }

    public function editLinksAction(): Action
    {
        return Action::make('editLinks')
            ->label('Editar enlaces')
            ->icon(Heroicon::OutlinedLink)
            ->modalWidth(Width::FiveExtraLarge)
            ->modalHeading(fn (array $arguments): string => ($arguments['type'] ?? '') === 'client'
                ? 'Enlaces de diseño · Cliente'
                : 'Enlaces de diseño · Empresa')
            ->modalDescription(fn (): string => $this->editingName)
            ->stickyModalHeader()
            ->stickyModalFooter()
            ->modalSubmitActionLabel('Guardar enlaces')
            ->fillForm(function (array $arguments): array {
                $record = $this->resolveTarget($arguments);
                $this->editingId = $record->getKey();
                $this->editingName = collect([$record->legal_name, $record instanceof Company ? $record->company_code : null,
                    $record->tax_id ? 'RUC '.$record->tax_id : null])->filter()->join(' · ');
                $this->canRemoveLinks = $this->editableQuery(true)->whereKey($this->editingId)->exists();
                $this->originalLinks = [];
                $links = $record->marketingAssetLinks;

                if (! $links instanceof MarketingAssetLink) {
                    return [];
                }

                $this->originalLinks = $links->only([...array_keys($this->linkFields()), 'notes']);

                return $this->originalLinks;
            })
            ->schema(function (): array {
                $fields = $this->linkFields();
                $groups = [
                    'Identidad corporativa' => ['logo_url', 'letterhead_url', 'business_card_url'],
                    'Documentos comerciales' => ['quotation_format_url', 'quotation_list_url', 'cover_letter_url'],
                    'Publicidad y difusión' => ['banner_url', 'brochure_url', 'flyer_url', 'promo_video_url'],
                    'Presencia digital' => ['website_url'],
                    'Otros materiales' => ['bank_card_url', 'binder_spine_url'],
                ];
                $sections = [];
                foreach ($groups as $heading => $attributes) {
                    $inputs = [];
                    foreach (array_intersect($attributes, array_keys($fields)) as $attribute) {
                        $inputs[] = TextInput::make($attribute)
                            ->label($fields[$attribute])
                            ->maxLength(500)
                            ->view('filament.marketing.pages.link-input', ['attribute' => $attribute]);
                    }
                    if (count($inputs) === 3) {
                        $inputs[2]->columnSpanFull();
                    }
                    if ($inputs) {
                        $sections[] = Section::make($heading)->compact()
                            ->extraAttributes(['class' => 'mk-form-group'])
                            ->columns(['default' => 1, 'md' => min(2, count($inputs))])
                            ->schema($inputs);
                    }
                }
                $sections[] = Textarea::make('notes')->label('Observaciones')
                    ->placeholder('Indicaciones para el equipo de Marketing')
                    ->rows(2)->maxLength(1000);

                return $sections;
            })
            ->action(function (array $arguments, array $data, SaveMarketingLinks $save): void {
                $record = $this->resolveTarget($arguments);
                abort_unless($this->editingId === $record->getKey(), 403);
                $canDelete = $this->editableQuery(true)->whereKey($record->getKey())->exists();

                try {
                    $save->handle($record, Filament::auth()->user(), $this->originalLinks, $data, $canDelete);
                } catch (ValidationException $exception) {
                    $path = $this->getMountedActionSchema()->getStatePath();
                    throw ValidationException::withMessages(collect($exception->errors())
                        ->mapWithKeys(fn ($messages, $field) => ["{$path}.{$field}" => $messages])->all());
                }

                Notification::make()->title('Cambios guardados')->success()->send();
            });
    }

    public function visualIdentityAction(): Action
    {
        return Action::make('visualIdentity')
            ->label(static::TARGET === 'client' ? 'Logotipo' : 'Identidad visual')
            ->icon(Heroicon::OutlinedSwatch)
            ->color('gray')
            ->modalWidth(static::TARGET === 'client' ? Width::Large : Width::TwoExtraLarge)
            ->modalHeading(static::TARGET === 'client' ? 'Logotipo del cliente' : 'Identidad visual de la empresa')
            ->modalDescription(fn (): string => $this->editingName)
            ->modalSubmitActionLabel('Guardar')
            ->modalAutofocus(false)
            ->fillForm(function (array $arguments): array {
                $record = $this->resolveTarget($arguments);
                $this->editingId = $record->getKey();
                $this->editingName = collect([
                    $record->legal_name,
                    $record instanceof Company ? $record->company_code : null,
                    $record->tax_id ? 'RUC '.$record->tax_id : null,
                ])->filter()->join(' · ');

                return $record instanceof MasterClient
                    ? ['logo_path' => $record->logo_path]
                    : $record->only(['logo_path', 'primary_color', 'secondary_color']);
            })
            ->schema(function (): array {
                if (static::TARGET === 'client') {
                    return [MasterClientForm::logoPathField()];
                }

                return [
                    Group::make(CompanyForm::visualIdentityFields())
                        ->columns(['default' => 1, 'md' => 2]),
                ];
            })
            ->action(function (array $arguments, array $data): void {
                $record = $this->resolveTarget($arguments);
                abort_unless($this->editingId === $record->getKey(), 403);

                if ($record instanceof MasterClient) {
                    $record->update([
                        'logo_path' => $data['logo_path'] ?? null,
                    ]);
                } else {
                    $record->update([
                        'logo_path' => $data['logo_path'] ?? null,
                        'primary_color' => $data['primary_color'] ?? null,
                        'secondary_color' => $data['secondary_color'] ?? null,
                    ]);
                }

                Notification::make()
                    ->title(static::TARGET === 'client' ? 'Logotipo actualizado' : 'Identidad visual actualizada')
                    ->success()
                    ->send();
            });
    }

    private function editableQuery(bool $delete = false): Builder
    {
        $permissions = [static::TARGET === 'client' ? 'marketing.clients' : 'marketing.companies'];
        if ($delete) {
            $permissions[] = 'marketing.delete';
        }

        return $this->permittedQuery($permissions);
    }

    private function permittedQuery(array $permissions): Builder
    {
        $user = Filament::auth()->user();
        $companies = $user->workspaceCompanies('marketing', $permissions);
        if (static::TARGET === 'company') {
            return $companies;
        }

        $clients = MasterClient::query();
        if (! $user->hasRole('super_admin')) {
            $clients->whereHas('companyClients', fn (Builder $q) => $q->whereIn('company_id', $companies->select('companies.id')));
        }

        return $clients;
    }

    private function resolveTarget(array $arguments, ?array $permissions = null): Company|MasterClient
    {
        abort_unless(static::canAccess() && ($arguments['type'] ?? '') === static::TARGET, 403);

        return ($permissions === null ? $this->editableQuery() : $this->permittedQuery($permissions))->findOrFail((int) ($arguments['id'] ?? 0));
    }

    private function listing(Builder $query): array
    {
        $fields = $this->linkFields();
        $resource = array_key_exists($this->resourceType, $fields) ? $this->resourceType : null;
        $query->with('marketingAssetLinks.updatedBy');
        $filtered = $resource || $this->recentOnly || $this->linkStatus !== '' || trim($this->search) !== '' || $this->targetId !== null;
        if ($this->targetId !== null) {
            $query->whereKey($this->targetId);
        } else {
            if ($resource || in_array($this->linkStatus, ['con', 'sin'], true)) {
                $selected = $resource ? [$resource => $fields[$resource]] : $fields;
                $query->whereHas('marketingAssetLinks', fn (Builder $links) => $links->withResources($selected), $this->linkStatus === 'sin' ? '<' : '>=', 1);
            }

            if ($this->recentOnly) {
                $query->whereHas('marketingAssetLinks', fn (Builder $links) => $links->where('updated_at', '>=', now()->subDays(7)));
            }
        }

        if ($this->sortBy === 'reciente') {
            $query->withMax('marketingAssetLinks as last_edit', 'updated_at')->orderByDesc('last_edit');
        }
        $query->orderBy('legal_name', $this->sortBy === 'inverso' ? 'desc' : 'asc')->orderBy('id');
        $records = $query->paginate(in_array($this->perPage, [15, 30, 50], true) ? $this->perPage : 15);
        $editableIds = $this->editableQuery()->whereKey($records->getCollection()->modelKeys())->pluck('id')->all();

        $historyIds = $this->permittedQuery(['marketing.history'])->whereKey($records->getCollection()->modelKeys())->pluck('id')->all();

        return compact('records', 'editableIds', 'historyIds', 'filtered', 'resource');
    }
}

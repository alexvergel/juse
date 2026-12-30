<?php

namespace App\Filament\Marketing\Pages;

use App\Models\CompanyFormat;
use App\Services\Formats\StoreCompanyFormat;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;

class MarketingFormatsPage extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'formatos';

    protected static ?string $title = 'Formatos';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected string $view = 'filament.marketing.pages.formats';

    public ?int $companyId = null;

    public string $type = 'quotation';

    public $file = null;

    #[Locked]
    public ?string $version = null;

    public static function canAccess(): bool
    {
        return MarketingDashboard::canAccess();
    }

    private function companies(bool $edit = false): Builder
    {
        abort_unless(static::canAccess(), 403);

        return Filament::auth()->user()->workspaceCompanies('marketing', $edit ? ['marketing.companies'] : []);
    }

    public function mount(): void
    {
        $this->companyId = $this->companies()->newestRegistrations()->value('id');
        $this->refreshSelection();
    }

    public function updatedCompanyId(): void
    {
        $this->refreshSelection();
    }

    public function updatedType(): void
    {
        $this->refreshSelection();
    }

    private function refreshSelection(): void
    {
        abort_unless(isset(CompanyFormat::TYPES[$this->type]), 404);
        if ($this->companyId) {
            $this->companies()->findOrFail($this->companyId);
        }
        $this->reset('file');
        $this->resetValidation();
        $this->version = CompanyFormat::where('company_id', $this->companyId)->where('type', $this->type)->value('path');
    }

    public function saveFormat(StoreCompanyFormat $store): void
    {
        $company = $this->companies(true)->findOrFail($this->companyId);
        $this->validate(['file' => 'required|file|max:5120'], ['file.required' => 'Selecciona un libro de Excel.', 'file.max' => 'El archivo no puede superar los 5 MB.']);
        $store->save($company, $this->type, $this->file->getRealPath(), $this->file->getClientOriginalName(), Filament::auth()->id(), $this->version);
        $this->refreshSelection();
        Notification::make()->success()->title('Formato guardado')->send();
    }

    protected function getViewData(): array
    {
        $companies = $this->companies()->newestRegistrations()->get(['id', 'legal_name', 'tax_id'])->keyBy('id');
        $company = $companies->get($this->companyId);
        abort_if($this->companyId && ! $company, 404);
        $formats = $company ? CompanyFormat::where('company_id', $company->id)->get()->keyBy('type') : collect();
        $active = $formats->get($this->type);
        $editable = $company && $this->companies(true)->whereKey($company->id)->exists();

        return compact('companies', 'company', 'formats', 'active', 'editable');
    }
}

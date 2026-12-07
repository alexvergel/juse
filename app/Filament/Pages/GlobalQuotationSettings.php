<?php

namespace App\Filament\Pages;

use App\Models\QuotationSetting;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/**
 * @property-read Schema $form
 */
class GlobalQuotationSettings extends Page
{
    protected static ?string $slug = 'configuracion-cotizacion';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Configuración de cotización';

    protected static string|\UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Configuración de cotización';

    protected string $view = 'filament.pages.global-quotation-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    public function mount(): void
    {
        $this->form->fill(QuotationSetting::current()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    TextInput::make('quotation_layout')
                        ->label('Distribución de cotización')
                        ->maxLength(255)
                        ->nullable(),
                    TextInput::make('tax_rate')
                        ->label('IGV (%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->required(),
                    TextInput::make('product_block_days')
                        ->label('Días de bloqueo por cliente y producto')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(65535)
                        ->required(),
                ])
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Guardar cambios')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();

        DB::transaction(function () use ($data): void {
            $settings = QuotationSetting::current();
            $settings->fill($data)->save();
            $settings->syncCompanies();
        });

        Notification::make()
            ->success()
            ->title('Configuración actualizada')
            ->send();
    }
}

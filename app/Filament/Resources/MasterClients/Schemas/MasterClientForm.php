<?php

namespace App\Filament\Resources\MasterClients\Schemas;

use App\Models\MasterClient;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MasterClientForm
{
    public static function configure(Schema $schema, ?Model $record = null): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del cliente')
                    ->description('Registra sus datos principales. La empresa se vincula desde la vista de asignación de clientes.')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema(self::fields(
                        enforceUniqueTaxId: true,
                        ignoredTaxId: $record?->getKey(),
                    )),
            ]);
    }

    /**
     * @return array<int, TextInput|Textarea|ToggleButtons>
     */
    public static function fields(bool $enforceUniqueTaxId = false, int|string|null $ignoredTaxId = null): array
    {
        $taxIdRules = [];

        if ($enforceUniqueTaxId) {
            $uniqueRule = Rule::unique('master_clients', 'tax_id');

            if ($ignoredTaxId !== null) {
                $uniqueRule->ignore($ignoredTaxId);
            }

            $taxIdRules[] = $uniqueRule;
        }

        return [
            TextInput::make('legal_name')
                ->label('Razón social')
                ->required()
                ->maxLength(255)
                ->extraInputAttributes(self::uppercaseInputAttributes())
                ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state))
                ->columnSpanFull(),
            ToggleButtons::make('status')
                ->label('Estado')
                ->options(MasterClient::statusOptions())
                ->colors([
                    MasterClient::STATUS_ACTIVE => 'success',
                    MasterClient::STATUS_REVIEW => 'warning',
                    MasterClient::STATUS_INACTIVE => 'gray',
                ])
                ->inline()
                ->default(MasterClient::STATUS_ACTIVE)
                ->required()
                ->rules([Rule::in(array_keys(MasterClient::statusOptions()))])
                ->columnSpanFull(),
            TextInput::make('tax_id')
                ->label('RUC')
                ->placeholder('RUC del cliente')
                ->inputMode('numeric')
                ->maxLength(20)
                ->nullable()
                ->rules($taxIdRules),
            TextInput::make('phone')
                ->label('Celular')
                ->tel()
                ->maxLength(40)
                ->nullable(),
            Textarea::make('fiscal_address')
                ->label('Domicilio fiscal')
                ->rows(2)
                ->maxLength(255)
                ->extraInputAttributes(self::uppercaseInputAttributes())
                ->dehydrateStateUsing(fn (?string $state): ?string => self::uppercaseState($state))
                ->columnSpanFull(),
            TextInput::make('email')
                ->label('Correo')
                ->email()
                ->maxLength(255)
                ->nullable()
                ->columnSpanFull(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function uppercaseInputAttributes(): array
    {
        return [
            'x-on:input.capture' => '$el.value = $el.value.toUpperCase()',
        ];
    }

    private static function uppercaseState(?string $state): ?string
    {
        return $state === null ? null : Str::upper($state);
    }
}

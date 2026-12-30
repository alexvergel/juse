<?php

namespace App\Filament\Resources\Companies\Tables;

use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Company;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn ($query) => $query->newestRegistrations())
            ->defaultSortOptionLabel('Más recientes primero')
            ->columns([
                Stack::make([
                    ImageColumn::make('logo_path')
                        ->label('Logotipo')
                        ->disk('public')
                        ->defaultImageUrl(asset('images/company-placeholder.svg'))
                        ->alt(fn (?string $state): string => filled($state) ? 'Logotipo de empresa' : 'Empresa sin logotipo cargado')
                        ->alignCenter()
                        ->imageHeight('9.5rem')
                        ->imageWidth('100%')
                        ->extraImgAttributes([
                            'class' => 'company-card__image',
                            'loading' => 'lazy',
                        ])
                        ->extraAttributes(fn (Company $record): array => [
                            'class' => 'company-card__media',
                            'style' => self::logoGradientStyle($record),
                        ]),
                    Stack::make([
                        TextColumn::make('legal_name')
                            ->label('Razón social')
                            ->weight(FontWeight::SemiBold)
                            ->searchable()
                            ->sortable()
                            ->wrap()
                            ->extraAttributes(['class' => 'company-card__name']),
                        Split::make([
                            TextColumn::make('company_code')
                                ->label('ID')
                                ->formatStateUsing(fn (?string $state): string => filled($state) ? $state : 'Pendiente')
                                ->badge()
                                ->color('gray')
                                ->searchable()
                                ->sortable()
                                ->extraAttributes(['class' => 'company-card__code'])
                                ->grow(false),
                            TextColumn::make('is_active')
                                ->label('Estado')
                                ->formatStateUsing(fn (bool $state): string => $state ? 'Activo' : 'De baja')
                                ->badge()
                                ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                                ->grow(false),
                        ])->extraAttributes(['class' => 'company-card__identity']),
                        Stack::make([
                            Split::make([
                                TextColumn::make('tax_id')
                                    ->label('RUC')
                                    ->formatStateUsing(fn (?string $state): string => filled($state) ? 'RUC '.$state : 'RUC no registrado')
                                    ->icon(Heroicon::OutlinedIdentification)
                                    ->grow(false),
                                TextColumn::make('phone')
                                    ->label('Teléfono')
                                    ->icon(Heroicon::OutlinedPhone)
                                    ->placeholder('Sin teléfono')
                                    ->limit(14)
                                    ->tooltip(fn (?string $state): ?string => $state)
                                    ->extraAttributes(['class' => 'company-card__phone'])
                                    ->grow(false),
                            ])->extraAttributes(['class' => 'company-card__data-primary']),
                            TextColumn::make('email')
                                ->label('Correo')
                                ->icon(Heroicon::OutlinedEnvelope)
                                ->placeholder('Sin correo')
                                ->wrap()
                                ->tooltip(fn (?string $state): ?string => $state)
                                ->extraAttributes(['class' => 'company-card__email']),
                        ])
                            ->space(1)
                            ->extraAttributes(['class' => 'company-card__data']),
                    ])
                        ->space(1)
                        ->extraAttributes(['class' => 'company-card__details']),
                ])
                    ->extraAttributes(['class' => 'company-card__layout']),
            ])
            ->filters([
                //
            ])
            ->contentGrid([
                'md' => 2,
                'xl' => 4,
                '2xl' => 5,
            ])
            ->recordClasses('company-card')
            ->recordActions([
                ViewAction::make()
                    ->label('Ver más')
                    ->url(fn (Company $record): string => CompanyResource::getUrl('view', ['record' => $record])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    private static function logoGradientStyle(Company $record): ?string
    {
        $primaryColor = self::validHexColor($record->getAttribute('primary_color'));
        $secondaryColor = self::validHexColor($record->getAttribute('secondary_color'));

        if ($primaryColor === null && $secondaryColor === null) {
            return null;
        }

        $primaryColor ??= $secondaryColor;

        if ($secondaryColor === null || strcasecmp($primaryColor, $secondaryColor) === 0) {
            $secondaryColor = \sprintf('color-mix(in srgb, %s 68%%, white)', $primaryColor);
        }

        return \sprintf(
            '--company-card-primary: %s; --company-card-secondary: %s;',
            $primaryColor,
            $secondaryColor,
        );
    }

    private static function validHexColor(mixed $color): ?string
    {
        return \is_string($color) && preg_match('/\A#[\da-f]{6}\z/i', $color) === 1
            ? $color
            : null;
    }
}

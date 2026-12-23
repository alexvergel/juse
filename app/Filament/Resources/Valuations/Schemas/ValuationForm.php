<?php

namespace App\Filament\Resources\Valuations\Schemas;

use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\QuotationSetting;
use App\Models\User;
use App\Services\Valuations\ProductBlocker;
use App\Services\Valuations\ValuationCalculator;
use Brick\Math\BigDecimal;
use Filament\Facades\Filament;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class ValuationForm
{
    private const string UNCLASSIFIED_CATEGORY = '__sin_clasificar__';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'xl' => 3])
                    ->extraAttributes(['class' => 'cz-workbench'])
                    ->columnSpanFull()
                    ->schema([
                        Group::make([
                            Section::make('1 · Empresa y cliente')
                                ->description('Elige la empresa que atiende la operación y el cliente de su cartera.')
                                ->icon('heroicon-o-building-office-2')
                                ->columns(2)
                                ->schema([
                                    Select::make('company_id')
                                        ->label('Empresa')
                                        ->options(fn (): array => self::availableCompanies())
                                        ->default(fn (): ?int => self::authorizedCompany(request()->integer('empresa'))?->getKey())
                                        ->searchable()
                                        ->live()
                                        ->afterStateUpdated(function (Set $set): void {
                                            $set('company_client_id', null);
                                            $set('items', []);
                                        })
                                        ->required(),
                                    Select::make('company_client_id')
                                        ->label('Cliente')
                                        ->options(fn (Get $get): array => self::availableClients($get('company_id')))
                                        ->searchable()
                                        ->live()
                                        ->afterStateUpdated(fn (Set $set) => $set('items', []))
                                        ->required(),
                                    TextInput::make('exchange_rate')
                                        ->label('Tipo de cambio (S/ por USD)')
                                        ->numeric()
                                        ->step('0.000001')
                                        ->minValue(0.000001)
                                        ->required()
                                        ->readOnly()
                                        ->dehydrated()
                                        ->default(fn (): ?string => QuotationSetting::current()->exchange_rate)
                                        ->helperText(fn (): string => QuotationSetting::current()->exchange_rate === null
                                            ? 'No hay un tipo de cambio configurado. Solicita al administrador que lo defina en Configuración.'
                                            : 'El administrador lo define en Configuración. Se conserva en el historial de esta valorización.')
                                        ->columnSpanFull(),
                                ]),
                            Section::make('2 · Productos y repuestos')
                                ->description('Elige el rubro y el tipo de producto para ver todos los productos asignados a la empresa.')
                                ->icon('heroicon-o-cube')
                                ->schema([
                                    Repeater::make('items')
                                        ->label('Detalle de productos')
                                        ->schema([
                                            Select::make('rubro')
                                                ->label('Rubro')
                                                ->options(fn (Get $get): array => self::availableRubroOptions($get('../../company_id')))
                                                ->live()
                                                ->afterStateUpdated(function (Set $set): void {
                                                    $set('product_category', null);
                                                    $set('company_product_id', null);
                                                })
                                                ->required()
                                                ->columnSpan(6),
                                            Select::make('product_category')
                                                ->label('Tipo de producto')
                                                ->options(fn (Get $get): array => self::availableProductCategoryOptions(
                                                    $get('../../company_id'),
                                                    $get('rubro'),
                                                ))
                                                ->live()
                                                ->afterStateUpdated(fn (Set $set) => $set('company_product_id', null))
                                                ->visible(fn (Get $get): bool => filled($get('rubro')))
                                                ->required()
                                                ->columnSpan(6),
                                            Select::make('company_product_id')
                                                ->label('Producto')
                                                ->options(fn (Get $get): array => self::productOptions(
                                                    $get('../../company_id'),
                                                    $get('../../company_client_id'),
                                                    $get('rubro'),
                                                    $get('product_category'),
                                                ))
                                                ->searchable()
                                                ->getSearchResultsUsing(fn (string $search, Get $get): array => self::searchProducts($search, $get))
                                                ->getOptionLabelUsing(fn ($value, Get $get): ?string => self::selectedProductLabel($value, $get))
                                                ->live()
                                                ->disabled(fn (Get $get): bool => ! filled($get('rubro')) || ! filled($get('product_category')))
                                                ->afterStateUpdated(function (Set $set): void {
                                                    $set('spare_parts', []);
                                                    $set('force_unlock', false);
                                                    $set('unlock_reason', null);
                                                })
                                                ->required()
                                                ->columnSpan(8),
                                            TextInput::make('quantity')
                                                ->label('Cantidad')
                                                ->numeric()
                                                ->step('0.0001')
                                                ->minValue(0.0001)
                                                ->default(1)
                                                ->required()
                                                ->live(debounce: 500)
                                                ->columnSpan(4),
                                            Placeholder::make('spare_parts_unavailable')
                                                ->label('Repuestos')
                                                ->content('Hay repuestos asociados, pero ninguno está activo con precio en el catálogo de esta empresa.')
                                                ->visible(fn (Get $get): bool => self::hasSpareParts(
                                                    $get('company_product_id'),
                                                    $get('../../company_id'),
                                                ) && ! self::hasAvailableCompanySpareParts(
                                                    $get('company_product_id'),
                                                    $get('../../company_id'),
                                                ))
                                                ->columnSpanFull(),
                                            Repeater::make('spare_parts')
                                                ->label('Repuestos asociados')
                                                ->schema([
                                                    Select::make('company_product_id')
                                                        ->label('Repuesto')
                                                        ->options(fn (Get $get): array => self::suggestedSpareParts(
                                                            $get('../../company_product_id'),
                                                            $get('../../../../company_id'),
                                                            $get('../../../../company_client_id'),
                                                        ))
                                                        ->searchable()
                                                        ->getSearchResultsUsing(fn (string $search, Get $get): array => self::searchSpareParts($search, $get))
                                                        ->getOptionLabelUsing(fn ($value, Get $get): ?string => self::selectedSparePartLabel($value, $get))
                                                        ->live()
                                                        ->required()
                                                        ->columnSpan(8),
                                                    TextInput::make('quantity')
                                                        ->label('Cantidad')
                                                        ->numeric()
                                                        ->step('0.0001')
                                                        ->minValue(0.0001)
                                                        ->default(1)
                                                        ->required()
                                                        ->live(debounce: 500)
                                                        ->columnSpan(4),
                                                    Toggle::make('force_unlock')
                                                        ->label('Autorizar uso aunque esté bloqueado')
                                                        ->visible(fn (Get $get): bool => self::canUnlock($get('../../../../company_id')))
                                                        ->live()
                                                        ->columnSpan(12),
                                                    Textarea::make('unlock_reason')->live(debounce: 600)
                                                        ->label('Motivo del desbloqueo')
                                                        ->rows(2)
                                                        ->maxLength(2000)
                                                        ->visible(fn (Get $get): bool => (bool) $get('force_unlock'))
                                                        ->columnSpan(12),
                                                ])
                                                ->columns(12)
                                                ->addActionLabel('Agregar repuesto')
                                                ->visible(fn (Get $get): bool => self::hasAvailableCompanySpareParts(
                                                    $get('company_product_id'),
                                                    $get('../../company_id'),
                                                ))
                                                ->columnSpanFull(),
                                            Toggle::make('force_unlock')
                                                ->label('Autorizar uso aunque esté bloqueado')
                                                ->visible(fn (Get $get): bool => self::canUnlock($get('../../company_id')))
                                                ->live()
                                                ->columnSpan(12),
                                            Textarea::make('unlock_reason')->live(debounce: 600)
                                                ->label('Motivo del desbloqueo')
                                                ->rows(2)
                                                ->maxLength(2000)
                                                ->visible(fn (Get $get): bool => (bool) $get('force_unlock'))
                                                ->columnSpan(12),
                                        ])
                                        ->columns(12)
                                        ->addActionLabel('Agregar otro producto')
                                        ->extraAttributes(['class' => 'cz-items'])
                                        ->reorderable()
                                        ->minItems(1)
                                        ->required(),
                                ]),
                        ])
                            ->extraAttributes(['class' => 'cz-workbench__main'])
                            ->columnSpan(['default' => 1, 'xl' => 2]),
                        Group::make([
                            Section::make('Resumen')
                                ->description('Se actualiza al agregar productos y repuestos.')
                                ->icon('heroicon-o-calculator')
                                ->schema([
                                    Placeholder::make('valuation_totals')
                                        ->label('Totales estimados')
                                        ->hiddenLabel()
                                        ->content(fn (Get $get): View => view(
                                            'filament.resources.valuations.components.totals-preview',
                                            ['totals' => self::previewTotals($get)],
                                        )),
                                ]),
                        ])
                            ->extraAttributes(['class' => 'cz-workbench__summary'])
                            ->columnSpan(['default' => 1, 'xl' => 1]),
                    ]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function availableCompanies(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        return $user->accessibleCompanies(['valuations.create'])
            ->orderBy('legal_name')
            ->pluck('legal_name', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function availableClients(mixed $companyId): array
    {
        $company = self::authorizedCompany($companyId);

        if ($company === null) {
            return [];
        }

        return $company->clients()
            ->with('masterClient')
            ->whereHas('masterClient')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn ($client): array => [
                $client->id => self::clientLabel($client->masterClient),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private static function availableRubroOptions(mixed $companyId): array
    {
        $company = self::authorizedCompany($companyId);

        if ($company === null) {
            return [];
        }

        return self::assignedMasterProductsQuery($company)
            ->whereNotNull('rubro')
            ->distinct()
            ->orderBy('rubro')
            ->pluck('rubro')
            ->mapWithKeys(fn (string $rubro): array => [
                $rubro => MasterProduct::RUBROS[$rubro] ?? $rubro,
            ])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private static function availableProductCategoryOptions(mixed $companyId, mixed $rubro): array
    {
        $company = self::authorizedCompany($companyId);

        if ($company === null || ! is_string($rubro) || ! array_key_exists($rubro, MasterProduct::RUBROS)) {
            return [];
        }

        $query = self::assignedMasterProductsQuery($company)->where('rubro', $rubro);
        $categories = (clone $query)
            ->whereNotNull('product_category')
            ->where('product_category', '!=', '')
            ->distinct()
            ->orderBy('product_category')
            ->pluck('product_category')
            ->mapWithKeys(fn (string $category): array => [$category => $category])
            ->all();

        if ((clone $query)->where(function (Builder $query): void {
            $query->whereNull('product_category')
                ->orWhere('product_category', '');
        })->exists()) {
            $categories[self::UNCLASSIFIED_CATEGORY] = 'Sin clasificar';
        }

        return $categories;
    }

    /**
     * @return array<int, string>
     */
    private static function productOptions(
        mixed $companyId,
        mixed $clientId,
        mixed $rubro,
        mixed $category,
    ): array {
        $company = self::authorizedCompany($companyId);

        if (
            $company === null
            || ! is_numeric($clientId)
            || ! is_string($rubro)
            || ! array_key_exists($rubro, MasterProduct::RUBROS)
            || ! is_string($category)
        ) {
            return [];
        }

        $products = self::activeProductQuery($company, $rubro, $category)
            ->orderBy('company_products.id')
            ->get();
        $latestUseDates = app(ProductBlocker::class)->latestUseDates(
            $company->id,
            (int) $clientId,
            $products->modelKeys(),
        );

        return $products->mapWithKeys(fn (CompanyProduct $product): array => [
            $product->id => self::productLabel($product, $company, $latestUseDates->get($product->id)),
        ])->all();
    }

    /**
     * @return array<int, string>
     */
    private static function searchProducts(string $search, Get $get): array
    {
        $company = self::authorizedCompany($get('../../company_id'));
        $clientId = $get('../../company_client_id');
        $rubro = $get('rubro');
        $category = $get('product_category');

        if (
            $company === null
            || ! is_numeric($clientId)
            || ! is_string($rubro)
            || ! array_key_exists($rubro, MasterProduct::RUBROS)
            || ! is_string($category)
        ) {
            return [];
        }

        $products = self::activeProductQuery($company, $rubro, $category)
            ->where(function (Builder $query) use ($search): void {
                $query->where('company_code', 'like', "%{$search}%")
                    ->orWhereHas('masterProduct', function (Builder $productQuery) use ($search): void {
                        $productQuery->where('code', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhere('product_category', 'like', "%{$search}%");
                    });
            })
            ->orderBy('company_products.id')
            ->limit(50)
            ->get();
        $latestUseDates = app(ProductBlocker::class)->latestUseDates(
            $company->id,
            (int) $clientId,
            $products->modelKeys(),
        );

        return $products->mapWithKeys(fn (CompanyProduct $product): array => [
            $product->id => self::productLabel($product, $company, $latestUseDates->get($product->id)),
        ])->all();
    }

    private static function selectedProductLabel(mixed $value, Get $get): ?string
    {
        $company = self::authorizedCompany($get('../../company_id'));
        $clientId = $get('../../company_client_id');
        $product = self::selectedCompanyProduct($value, $company, 'product');

        if ($product === null || ! is_numeric($clientId)) {
            return null;
        }

        $latestUseDate = app(ProductBlocker::class)
            ->latestUseDates($company->id, (int) $clientId, [$product->id])
            ->get($product->id);

        return self::productLabel($product, $company, $latestUseDate);
    }

    /**
     * @return array<int, string>
     */
    private static function suggestedSpareParts(mixed $parentProductId, mixed $companyId, mixed $clientId): array
    {
        $company = self::authorizedCompany($companyId);
        $parentProduct = self::selectedCompanyProduct($parentProductId, $company, 'product');

        if ($company === null || $parentProduct === null || ! is_numeric($clientId)) {
            return [];
        }

        $products = self::availableSparePartQuery($company, $parentProduct)
            ->inRandomOrder()
            ->limit(6)
            ->get();
        $latestUseDates = app(ProductBlocker::class)->latestUseDates(
            $company->id,
            (int) $clientId,
            $products->modelKeys(),
        );

        return $products->mapWithKeys(fn (CompanyProduct $product): array => [
            $product->id => self::productLabel($product, $company, $latestUseDates->get($product->id)),
        ])->all();
    }

    /**
     * @return array<int, string>
     */
    private static function searchSpareParts(string $search, Get $get): array
    {
        $company = self::authorizedCompany($get('../../../../company_id'));
        $clientId = $get('../../../../company_client_id');
        $parentProduct = self::selectedCompanyProduct(
            $get('../../company_product_id'),
            $company,
            'product',
        );

        if ($company === null || $parentProduct === null || ! is_numeric($clientId)) {
            return [];
        }

        $products = self::availableSparePartQuery($company, $parentProduct)
            ->where(function (Builder $query) use ($search): void {
                $query->where('company_code', 'like', "%{$search}%")
                    ->orWhereHas('masterProduct', function (Builder $productQuery) use ($search): void {
                        $productQuery->where('code', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
            })
            ->orderBy('company_products.id')
            ->limit(50)
            ->get();
        $latestUseDates = app(ProductBlocker::class)->latestUseDates(
            $company->id,
            (int) $clientId,
            $products->modelKeys(),
        );

        return $products->mapWithKeys(fn (CompanyProduct $product): array => [
            $product->id => self::productLabel($product, $company, $latestUseDates->get($product->id)),
        ])->all();
    }

    private static function selectedSparePartLabel(mixed $value, Get $get): ?string
    {
        $company = self::authorizedCompany($get('../../../../company_id'));
        $clientId = $get('../../../../company_client_id');
        $parentProduct = self::selectedCompanyProduct(
            $get('../../company_product_id'),
            $company,
            'product',
        );
        $product = self::selectedCompanyProduct($value, $company, 'spare_part');

        if ($company === null || $parentProduct === null || $product === null || ! is_numeric($clientId)) {
            return null;
        }

        $isAssociated = $parentProduct->masterProduct->spareParts()
            ->whereKey($product->master_product_id)
            ->exists();

        if (! $isAssociated) {
            return null;
        }

        $latestUseDate = app(ProductBlocker::class)
            ->latestUseDates($company->id, (int) $clientId, [$product->id])
            ->get($product->id);

        return self::productLabel($product, $company, $latestUseDate);
    }

    private static function hasSpareParts(mixed $companyProductId, mixed $companyId): bool
    {
        $company = self::authorizedCompany($companyId);
        $product = self::selectedCompanyProduct($companyProductId, $company, 'product');

        return $product !== null
            && $product->masterProduct->spareParts()->where('is_active', true)->exists();
    }

    private static function hasAvailableCompanySpareParts(mixed $companyProductId, mixed $companyId): bool
    {
        $company = self::authorizedCompany($companyId);
        $product = self::selectedCompanyProduct($companyProductId, $company, 'product');

        return $company !== null
            && $product !== null
            && self::availableSparePartQuery($company, $product)->exists();
    }

    private static function assignedMasterProductsQuery(Company $company): Builder
    {
        return MasterProduct::query()
            ->where('type', 'product')
            ->where('is_active', true)
            ->whereHas('companyCatalogEntries', fn (Builder $query): Builder => $query
                ->where('company_id', $company->id)
                ->where('is_active', true));
    }

    private static function activeProductQuery(
        Company $company,
        ?string $rubro = null,
        ?string $category = null,
    ): Builder {
        return $company->catalogProducts()
            ->with('masterProduct')
            ->where('is_active', true)
            ->whereHas('masterProduct', function (Builder $query) use ($rubro, $category): void {
                $query
                    ->where('is_active', true)
                    ->where('type', 'product');

                if ($rubro !== null) {
                    $query->where('rubro', $rubro);
                }

                if ($category === self::UNCLASSIFIED_CATEGORY) {
                    $query->where(function (Builder $query): void {
                        $query->whereNull('product_category')
                            ->orWhere('product_category', '');
                    });
                } elseif ($category !== null) {
                    $query->where('product_category', $category);
                }
            })
            ->getQuery();
    }

    private static function availableSparePartQuery(Company $company, CompanyProduct $parentProduct): Builder
    {
        $sparePartIds = $parentProduct->masterProduct->spareParts()
            ->where('is_active', true)
            ->select('master_products.id');

        return $company->catalogProducts()
            ->with('masterProduct')
            ->where('is_active', true)
            ->whereIn('master_product_id', $sparePartIds)
            ->whereHas('masterProduct', fn (Builder $query) => $query
                ->where('is_active', true)
                ->where('type', 'spare_part'))
            ->getQuery();
    }

    private static function selectedCompanyProduct(
        mixed $value,
        ?Company $company,
        ?string $type = null,
    ): ?CompanyProduct {
        if ($company === null || ! is_numeric($value)) {
            return null;
        }

        $query = $company->catalogProducts()
            ->with('masterProduct')
            ->where('is_active', true)
            ->whereHas('masterProduct', function (Builder $productQuery) use ($type): void {
                $productQuery->where('is_active', true);

                if ($type !== null) {
                    $productQuery->where('type', $type);
                }
            });

        return $query->find($value);
    }

    private static function productLabel(CompanyProduct $product, Company $company, ?string $latestUseDate): string
    {
        $code = $product->company_code ?: $product->masterProduct->code;
        $label = sprintf(
            '%s — %s%s | %s %s',
            $code,
            $product->masterProduct->description,
            filled($product->masterProduct->product_category)
                ? ' · '.$product->masterProduct->product_category
                : '',
            $product->currency === 'PEN' ? 'S/' : '$',
            number_format((float) $product->price, 2, '.', ','),
        );
        $blockedUntil = app(ProductBlocker::class)->blockedUntil($latestUseDate, $company->product_block_days);

        if ($blockedUntil !== null) {
            $label .= ' | BLOQUEADO hasta '.$blockedUntil->format('d/m/Y H:i');
        }

        return $label;
    }

    /**
     * @return array<string, bool|string>
     */
    private static function previewTotals(Get $get): array
    {
        $company = self::authorizedCompany($get('company_id'));
        $clientId = $get('company_client_id');
        $exchangeRate = $get('exchange_rate');

        if ($company === null || ! is_numeric($clientId)) {
            return [
                'ready' => false,
                'message' => 'Selecciona la empresa y el cliente para continuar.',
            ];
        }

        if (! is_numeric($exchangeRate) || BigDecimal::of((string) $exchangeRate)->compareTo('0') <= 0) {
            return [
                'ready' => false,
                'message' => 'El tipo de cambio no está configurado. Solicita al administrador que lo defina en Configuración.',
            ];
        }

        $items = [];

        foreach ((array) $get('items') as $item) {
            if (! is_array($item) || ! is_numeric($item['company_product_id'] ?? null)) {
                continue;
            }

            $items[] = $item;

            foreach ((array) ($item['spare_parts'] ?? []) as $sparePart) {
                if (is_array($sparePart)) {
                    $items[] = $sparePart;
                }
            }
        }

        $items = collect($items)->filter(fn ($item): bool => is_numeric($item['company_product_id'] ?? null)
            && is_numeric($item['quantity'] ?? null)
            && BigDecimal::of((string) $item['quantity'])->compareTo('0') > 0);

        if ($items->isEmpty()) {
            return [
                'ready' => false,
                'message' => 'Agrega un producto y una cantidad válida para calcular los totales.',
            ];
        }

        $products = $company->catalogProducts()
            ->with('masterProduct')
            ->where('is_active', true)
            ->whereHas('masterProduct', fn (Builder $query) => $query->where('is_active', true))
            ->whereIn('id', $items->pluck('company_product_id')->map(fn ($id): int => (int) $id)->unique())
            ->get()
            ->keyBy('id');
        $calculator = app(ValuationCalculator::class);
        $lines = $items->map(function (array $item) use ($products, $company, $exchangeRate, $calculator): ?array {
            $product = $products->get((int) $item['company_product_id']);

            if (! $product instanceof CompanyProduct) {
                return null;
            }

            return $calculator->calculate(
                $product,
                (string) $item['quantity'],
                (string) $exchangeRate,
                (string) $company->tax_rate,
            );
        })->filter();

        if ($lines->isEmpty()) {
            return [
                'ready' => false,
                'message' => 'No hay productos activos disponibles para esta empresa.',
            ];
        }

        $totals = $calculator->summarize($lines);

        return [
            'ready' => true,
            'line_count' => $lines->count(),
            'subtotal_pen' => number_format((float) $totals['subtotal_pen'], 2, '.', ','),
            'tax_pen' => number_format((float) $totals['tax_pen'], 2, '.', ','),
            'total_pen' => number_format((float) $totals['total_pen'], 2, '.', ','),
            'subtotal_usd' => number_format((float) $totals['subtotal_usd'], 2, '.', ','),
            'tax_usd' => number_format((float) $totals['tax_usd'], 2, '.', ','),
            'total_usd' => number_format((float) $totals['total_usd'], 2, '.', ','),
            'total_weight' => number_format((float) $totals['total_weight'], 2, '.', ','),
        ];
    }

    private static function clientLabel(mixed $client): string
    {
        if (filled($client->tax_id)) {
            return "{$client->legal_name} — {$client->tax_id}";
        }

        return $client->legal_name;
    }

    private static function canUnlock(mixed $companyId): bool
    {
        $company = self::authorizedCompany($companyId);
        $user = Filament::auth()->user();

        return $company !== null
            && $user instanceof User
            && $user->hasCompanyPermission($company, 'valuations.unlock');
    }

    private static function authorizedCompany(mixed $companyId): ?Company
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! is_numeric($companyId)) {
            return null;
        }

        $company = Company::query()
            ->where('is_active', true)
            ->find($companyId);

        if (! $company instanceof Company || ! $user->hasCompanyPermission($company, 'valuations.create')) {
            return null;
        }

        return $company;
    }
}

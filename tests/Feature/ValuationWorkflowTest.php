<?php

namespace Tests\Feature;

use App\Actions\Valuations\SaveValuation;
use App\Filament\Resources\Valuations\Pages\CreateValuation;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\QuotationSetting;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ValuationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_saves_pen_usd_tax_weight_and_recipient_snapshots(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa A');
        $client = $this->createClient($company, 'Destinatario original');
        $product = $this->createProduct($company, '118.0000', 'PEN', '1.2500');
        $user = $this->userWithCompanyRole($company, 'ventas');

        $valuation = app(SaveValuation::class)->handle($user, $this->valuationData($company, $client, $product));
        $client->masterClient->update(['legal_name' => 'Destinatario actualizado']);

        $this->assertSame('200.0000', $valuation->subtotal_pen);
        $this->assertSame('36.0000', $valuation->tax_pen);
        $this->assertSame('236.0000', $valuation->total_pen);
        $this->assertSame('53.3334', $valuation->subtotal_usd);
        $this->assertSame('9.6000', $valuation->tax_usd);
        $this->assertSame('62.9334', $valuation->total_usd);
        $this->assertSame('2.5000', $valuation->total_weight);
        $this->assertSame('Destinatario original', $valuation->fresh()->client_name);
        $this->assertDatabaseHas('valuation_items', [
            'valuation_id' => $valuation->id,
            'product_code' => 'P-'.$company->id,
            'unit_price_pen' => '118.0000',
            'unit_net_pen' => '100.0000',
            'line_total_pen' => '236.0000',
        ]);
    }

    public function test_it_adds_product_associated_spare_parts_as_valuation_lines(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa repuestos');
        $client = $this->createClient($company);
        $product = $this->createProduct($company);
        $spareMasterProduct = MasterProduct::query()->create([
            'type' => 'spare_part',
            'code' => 'SP-01',
            'description' => 'Kit de mantenimiento',
            'unit_of_measure' => 'UND',
            'unit_weight' => '0.5000',
        ]);
        $product->masterProduct->spareParts()->attach($spareMasterProduct);
        $sparePart = CompanyProduct::query()->create([
            'company_id' => $company->id,
            'master_product_id' => $spareMasterProduct->id,
            'price' => '8.0000',
            'currency' => 'PEN',
        ]);
        $user = $this->userWithCompanyRole($company, 'ventas');
        $data = $this->valuationData($company, $client, $product);
        $data['items'][0]['spare_parts'] = [[
            'company_product_id' => $sparePart->id,
            'quantity' => '3',
        ]];

        $valuation = app(SaveValuation::class)->handle($user, $data);
        $spareLine = $valuation->items()->where('company_product_id', $sparePart->id)->firstOrFail();

        $this->assertDatabaseCount('valuation_items', 2);
        $this->assertSame('Repuesto para Producto de prueba: Kit de mantenimiento', $spareLine->product_description);
        $this->assertSame('3.0000', $spareLine->quantity);
        $this->assertSame('260.0000', $valuation->total_pen);
    }

    public function test_valuation_form_loads_active_products_and_associated_spare_parts(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa con catálogo');
        $otherCompany = $this->createCompany('Otra empresa');
        QuotationSetting::current()->update(['exchange_rate' => '3.750000']);
        $client = $this->createClient($company);
        $product = $this->createProduct($company);
        $this->createProduct($otherCompany);
        $spareMasterProduct = MasterProduct::query()->create([
            'type' => 'spare_part',
            'code' => 'SP-FORM-01',
            'description' => 'Repuesto de prueba',
            'unit_of_measure' => 'UND',
            'unit_weight' => '0.5000',
        ]);
        $product->masterProduct->spareParts()->attach($spareMasterProduct);
        $sparePart = CompanyProduct::query()->create([
            'company_id' => $company->getKey(),
            'master_product_id' => $spareMasterProduct->getKey(),
            'price' => '8.0000',
            'currency' => 'PEN',
        ]);
        CompanyProduct::query()->create([
            'company_id' => $otherCompany->getKey(),
            'master_product_id' => $spareMasterProduct->getKey(),
            'price' => '8.0000',
            'currency' => 'PEN',
        ]);
        $user = $this->userWithCompanyRole($company, 'ventas');
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(CreateValuation::class)
            ->fillForm([
                'company_id' => $company->getKey(),
                'company_client_id' => $client->getKey(),
                'items' => [[
                    'rubro' => 'ferreteria',
                    'product_category' => 'GENERAL',
                    'company_product_id' => $product->getKey(),
                    'quantity' => '2',
                    'spare_parts' => [[
                        'company_product_id' => $sparePart->getKey(),
                        'quantity' => '1',
                    ]],
                ]],
            ])
            ->assertFormFieldExists(
                'exchange_rate',
                fn (TextInput $field): bool => $field->isReadOnly(),
            )
            ->assertSet('data.exchange_rate', '3.750000')
            ->assertFormFieldExists(
                'items.0.company_product_id',
                fn (Select $field): bool => array_keys($field->getSearchResults('Producto de prueba'))
                    === [$product->getKey()],
            )
            ->assertFormFieldExists(
                'items.0.spare_parts.0.company_product_id',
                fn (Select $field): bool => array_keys($field->getSearchResults('Repuesto de prueba'))
                    === [$sparePart->getKey()],
            );
    }

    public function test_valuation_form_lists_all_assigned_products_after_rubro_and_category_filters(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa con categorías');
        $otherCompany = $this->createCompany('Otra empresa');
        QuotationSetting::current()->update(['exchange_rate' => '3.750000']);
        $client = $this->createClient($company);
        $firstLens = $this->createCategorizedProduct(
            $company,
            'LENS-001',
            'Lentes de seguridad transparentes',
            'ferreteria',
            'LENTES DE SEGURIDAD',
        );
        $secondLens = $this->createCategorizedProduct(
            $company,
            'LENS-002',
            'Lentes de seguridad oscuros',
            'ferreteria',
            'LENTES DE SEGURIDAD',
        );
        $this->createCategorizedProduct(
            $company,
            'DRILL-001',
            'Broca de acero',
            'ferreteria',
            'BROCAS',
        );
        $this->createCategorizedProduct(
            $otherCompany,
            'LENS-OTHER',
            'Lentes de otra empresa',
            'ferreteria',
            'LENTES DE SEGURIDAD',
        );
        $user = $this->userWithCompanyRole($company, 'ventas');
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(CreateValuation::class)
            ->fillForm([
                'company_id' => $company->getKey(),
                'company_client_id' => $client->getKey(),
                'items' => [[
                    'rubro' => 'ferreteria',
                    'product_category' => 'LENTES DE SEGURIDAD',
                    'company_product_id' => $firstLens->getKey(),
                    'quantity' => '1',
                ]],
            ])
            ->assertFormFieldExists(
                'items.0.rubro',
                fn (Select $field): bool => $field->getOptions() === [
                    'ferreteria' => 'Ferretería',
                ],
            )
            ->assertFormFieldExists(
                'items.0.product_category',
                fn (Select $field): bool => array_keys($field->getOptions()) === [
                    'BROCAS',
                    'LENTES DE SEGURIDAD',
                ],
            )
            ->assertFormFieldExists(
                'items.0.company_product_id',
                fn (Select $field): bool => array_keys($field->getOptions()) === [
                    $firstLens->getKey(),
                    $secondLens->getKey(),
                ],
            );
    }

    public function test_valuation_form_saves_the_configured_exchange_rate_even_if_its_state_is_changed(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa con tipo de cambio');
        $client = $this->createClient($company);
        $product = $this->createProduct($company);
        QuotationSetting::current()->update(['exchange_rate' => '3.810000']);
        $user = $this->userWithCompanyRole($company, 'ventas');
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(CreateValuation::class)
            ->assertSet('data.exchange_rate', '3.810000')
            ->assertFormFieldExists(
                'exchange_rate',
                fn (TextInput $field): bool => $field->isReadOnly(),
            )
            ->fillForm([
                'company_id' => $company->getKey(),
                'company_client_id' => $client->getKey(),
                'exchange_rate' => '99.000000',
                'items' => [[
                    'rubro' => 'ferreteria',
                    'product_category' => 'GENERAL',
                    'company_product_id' => $product->getKey(),
                    'quantity' => '1',
                ]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('valuations', [
            'company_id' => $company->getKey(),
            'exchange_rate' => '3.810000',
        ]);
    }

    public function test_it_rejects_a_spare_part_not_associated_with_the_selected_product(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa repuestos');
        $client = $this->createClient($company);
        $product = $this->createProduct($company);
        $spareMasterProduct = MasterProduct::query()->create([
            'type' => 'spare_part',
            'code' => 'SP-02',
            'description' => 'Repuesto no relacionado',
        ]);
        $sparePart = CompanyProduct::query()->create([
            'company_id' => $company->id,
            'master_product_id' => $spareMasterProduct->id,
            'price' => '8.0000',
            'currency' => 'PEN',
        ]);
        $user = $this->userWithCompanyRole($company, 'ventas');
        $data = $this->valuationData($company, $client, $product);
        $data['items'][0]['spare_parts'] = [[
            'company_product_id' => $sparePart->id,
            'quantity' => '1',
        ]];

        try {
            app(SaveValuation::class)->handle($user, $data);
            $this->fail('A spare part must be associated with the selected main product.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.spare_parts.0.company_product_id', $exception->errors());
            $this->assertDatabaseCount('valuations', 0);
            $this->assertDatabaseCount('valuation_items', 0);
        }
    }

    public function test_it_converts_products_priced_in_usd_to_pen_with_the_saved_exchange_rate(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa USD');
        $client = $this->createClient($company);
        $product = $this->createProduct($company, '10.0000', 'USD');
        $user = $this->userWithCompanyRole($company, 'ventas');

        $valuation = app(SaveValuation::class)->handle($user, $this->valuationData($company, $client, $product));
        $item = $valuation->items()->firstOrFail();

        $this->assertSame('63.5594', $valuation->subtotal_pen);
        $this->assertSame('11.4406', $valuation->tax_pen);
        $this->assertSame('75.0000', $valuation->total_pen);
        $this->assertSame('16.9492', $valuation->subtotal_usd);
        $this->assertSame('3.0508', $valuation->tax_usd);
        $this->assertSame('20.0000', $valuation->total_usd);
        $this->assertSame('USD', $item->source_currency);
    }

    public function test_a_saved_product_is_blocked_for_ten_days_only_for_that_company_and_recipient(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa A');
        $otherCompany = $this->createCompany('Empresa B');
        $client = $this->createClient($company, 'Destinatario A');
        $otherClient = $this->createClient($company, 'Destinatario B');
        $product = $this->createProduct($company);
        $otherCompanyProduct = $this->createProduct($otherCompany);
        $user = $this->userWithCompanyRole($company, 'ventas');
        $role = Role::query()
            ->where('name', 'ventas')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $role->update(['area_id' => $area->getKey()]);
        $area->companies()->attach($otherCompany);

        $this->freezeTime();
        $firstValuation = app(SaveValuation::class)->handle($user, $this->valuationData($company, $client, $product));

        try {
            app(SaveValuation::class)->handle($user, $this->valuationData($company, $client, $product));
            $this->fail('The same product should be blocked for this recipient.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.company_product_id', $exception->errors());
        }

        $this->assertDatabaseCount('valuations', 1);
        $this->assertDatabaseHas('valuations', ['id' => $firstValuation->id]);

        $otherRecipientValuation = app(SaveValuation::class)->handle($user, $this->valuationData($company, $otherClient, $product));
        $otherCompanyValuation = app(SaveValuation::class)->handle($user, $this->valuationData($otherCompany, $this->createClient($otherCompany), $otherCompanyProduct));

        $this->travel(10)->days();

        $afterBlockValuation = app(SaveValuation::class)->handle($user, $this->valuationData($company, $client, $product));

        $this->assertModelExists($otherRecipientValuation);
        $this->assertModelExists($otherCompanyValuation);
        $this->assertModelExists($afterBlockValuation);
        $this->assertDatabaseCount('valuations', 4);
    }

    public function test_any_valuator_can_override_a_block_with_a_mandatory_audited_reason(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa A');
        $client = $this->createClient($company);
        $product = $this->createProduct($company);
        $user = $this->userWithCompanyRole($company, 'ventas');
        $action = app(SaveValuation::class);

        $firstValuation = $action->handle($user, $this->valuationData($company, $client, $product));
        $forcedData = $this->valuationData($company, $client, $product, [
            'force_unlock' => true,
            'unlock_reason' => 'Atención urgente autorizada',
        ]);

        try {
            $action->handle($user, $this->valuationData($company, $client, $product, [
                'force_unlock' => true,
                'unlock_reason' => 'Urgente',
            ]));
            $this->fail('A forced unlock must include a sufficiently detailed reason.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.unlock_reason', $exception->errors());
        }

        $unlockedValuation = $action->handle($user, $forcedData);

        $this->assertDatabaseHas('product_unlocks', [
            'company_id' => $company->id,
            'company_client_id' => $client->id,
            'company_product_id' => $product->id,
            'previous_valuation_id' => $firstValuation->id,
            'valuation_id' => $unlockedValuation->id,
            'user_id' => $user->id,
            'reason' => 'Atención urgente autorizada',
        ]);
    }

    public function test_sales_form_requires_a_comment_only_for_blocked_products_and_spares(): void
    {
        $this->seed(AccessControlSeeder::class);
        QuotationSetting::current()->update(['exchange_rate' => '3.494']);
        $company = $this->createCompany('Empresa de prueba');
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $area->companies()->syncWithoutDetaching([$company->getKey()]);
        $supervisorRole = Role::create([
            'name' => 'encargado_desbloqueos',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
        ]);
        $supervisorRole->syncPermissions(['valuations.view', 'valuations.view_team', 'valuations.create']);
        $user = User::factory()->create();
        $user->assignRole($supervisorRole);
        $client = $this->createClient($company);
        $product = $this->createProduct($company);
        $master = MasterProduct::query()->create([
            'type' => 'spare_part', 'code' => 'SP-12', 'description' => 'Repuesto',
            'unit_of_measure' => 'UND', 'unit_weight' => '0.5000',
        ]);
        $product->masterProduct->spareParts()->attach($master);
        $spare = CompanyProduct::query()->create([
            'company_id' => $company->id, 'master_product_id' => $master->id,
            'price' => '5.00', 'currency' => 'PEN',
        ]);
        $data = $this->valuationData($company, $client, $product);
        $data['items'][0] = [
            'rubro' => 'ferreteria', 'product_category' => 'GENERAL',
            ...$data['items'][0],
            'spare_parts' => [['company_product_id' => $spare->id, 'quantity' => 1]],
        ];
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');
        Livewire::test(CreateValuation::class)->fillForm($data)
            ->assertFormFieldHidden('items.0.force_unlock')
            ->assertFormFieldHidden('items.0.spare_parts.0.force_unlock');

        app(SaveValuation::class)->handle($user, $data);
        $form = Livewire::test(CreateValuation::class)->fillForm($data);
        $form->assertFormFieldVisible('items.0.force_unlock')
            ->assertFormFieldVisible('items.0.spare_parts.0.force_unlock')
            ->call('create')
            ->assertHasFormErrors(['items.0.company_product_id'])
            ->set('data.items.0.force_unlock', true)
            ->set('data.items.0.spare_parts.0.force_unlock', true)
            ->call('create')
            ->assertHasFormErrors(['items.0.unlock_reason' => 'required', 'items.0.spare_parts.0.unlock_reason' => 'required']);
        $this->assertDatabaseCount('product_unlocks', 0);
        $form->set('data.items.0.unlock_reason', 'Solicitud del cliente')
            ->set('data.items.0.spare_parts.0.unlock_reason', 'Repuesto adicional solicitado')
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseCount('product_unlocks', 2);
    }

    public function test_a_user_cannot_create_a_valuation_for_an_unassigned_company(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa autorizada');
        $otherCompany = $this->createCompany('Empresa no autorizada');
        $user = $this->userWithCompanyRole($company, 'ventas');
        $otherClient = $this->createClient($otherCompany);
        $otherProduct = $this->createProduct($otherCompany);

        try {
            app(SaveValuation::class)->handle(
                $user,
                $this->valuationData($otherCompany, $otherClient, $otherProduct),
            );
            $this->fail('A user must not create valuations for an unassigned company.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('valuations', 0);
            $this->assertDatabaseCount('valuation_items', 0);
        }
    }

    public function test_filament_exposes_valuations_to_super_admin_and_keeps_clients_read_only(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        $this->get('/cotizacion/clientes')->assertOk();
        $this->get('/cotizacion/clientes/crear')->assertNotFound();
        $this->get('/cotizacion/valorizaciones')->assertOk();
        $this->get('/cotizacion/valorizaciones/crear')->assertOk();
        $this->assertSame([], ValuationResource::getEloquentQuery()->pluck('id')->all());
    }

    public function test_company_query_filters_client_and_product_lists(): void
    {
        $this->seed(AccessControlSeeder::class);
        $selectedCompany = $this->createCompany('Empresa seleccionada');
        $otherCompany = $this->createCompany('Otra empresa');
        $selectedClient = $this->createClient($selectedCompany, 'Cliente visible');
        $otherClient = $this->createClient($otherCompany, 'Cliente no visible');
        $selectedProduct = $this->createProduct($selectedCompany);
        $otherProduct = $this->createProduct($otherCompany);
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        Table::configureUsing(
            static function (Table $table): void {
                $table->lazyLoaded(false);
            },
            function () use ($user, $selectedCompany, $selectedClient, $otherClient, $selectedProduct, $otherProduct): void {
                $this->actingAs($user)
                    ->get('/cotizacion/clientes?empresa='.$selectedCompany->getKey())
                    ->assertOk()
                    ->assertSeeText($selectedClient->masterClient->legal_name)
                    ->assertDontSeeText($otherClient->masterClient->legal_name);

                $this->get('/cotizacion/productos?empresa='.$selectedCompany->getKey())
                    ->assertOk()
                    ->assertSeeText($selectedProduct->masterProduct->code)
                    ->assertDontSeeText($otherProduct->masterProduct->code);
            },
        );
    }

    private function createCompany(string $name): Company
    {
        return Company::query()->create([
            'legal_name' => $name,
        ]);
    }

    private function createClient(Company $company, string $name = 'Destinatario de prueba'): CompanyClient
    {
        $masterClient = MasterClient::query()->create([
            'legal_name' => $name,
            'tax_id' => fake()->unique()->numerify('###########'),
        ]);

        return CompanyClient::query()->create([
            'company_id' => $company->id,
            'master_client_id' => $masterClient->id,
        ]);
    }

    private function createProduct(
        Company $company,
        string $price = '118.0000',
        string $currency = 'PEN',
        string $unitWeight = '1.2500',
    ): CompanyProduct {
        $masterProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'P-'.$company->id,
            'rubro' => 'ferreteria',
            'product_category' => 'GENERAL',
            'description' => 'Producto de prueba',
            'unit_of_measure' => 'UND',
            'unit_weight' => $unitWeight,
        ]);

        return CompanyProduct::query()->create([
            'company_id' => $company->id,
            'master_product_id' => $masterProduct->id,
            'price' => $price,
            'currency' => $currency,
        ]);
    }

    private function createCategorizedProduct(
        Company $company,
        string $code,
        string $description,
        string $rubro,
        string $category,
    ): CompanyProduct {
        $masterProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => $code,
            'rubro' => $rubro,
            'product_category' => $category,
            'description' => $description,
            'unit_of_measure' => 'UND',
            'unit_weight' => '1.0000',
        ]);

        return CompanyProduct::query()->create([
            'company_id' => $company->id,
            'master_product_id' => $masterProduct->id,
            'price' => '20.0000',
            'currency' => 'PEN',
        ]);
    }

    private function userWithCompanyRole(Company $company, string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::query()
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->firstOrFail();
        $areaName = $roleName === 'ventas' ? 'Cotización' : 'Administración';
        $area = Area::query()->where('nombre', $areaName)->firstOrFail();
        $role->update(['area_id' => $area->getKey()]);
        $user->assignRole($role);
        $area->companies()->syncWithoutDetaching([$company->getKey()]);

        return $user;
    }

    public function test_employee_can_add_multiple_products_from_catalog_picker_and_save_valuation(): void
    {
        $this->seed(AccessControlSeeder::class);
        QuotationSetting::current()->update(['exchange_rate' => '3.750000']);
        $company = $this->createCompany('Empresa Catálogo S.A.C.');
        $user = $this->userWithCompanyRole($company, 'ventas');
        $client = $this->createClient($company);
        $first = $this->createCategorizedProduct($company, 'CAT-001', 'Martillo de acero', 'ferreteria', 'HERRAMIENTAS');
        $second = $this->createCategorizedProduct($company, 'CAT-002', 'Taladro percutor', 'ferreteria', 'ELECTRICOS');

        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        $component = Livewire::test(CreateValuation::class)
            ->fillForm([
                'company_id' => $company->getKey(),
                'company_client_id' => $client->getKey(),
            ])
            ->callAction(
                \Filament\Actions\Testing\TestAction::make('addProducts')->schemaComponent('items'),
                data: [
                    'company_product_ids' => [$first->getKey(), $second->getKey()],
                ],
            );

        $items = array_values((array) $component->get('data.items'));
        $this->assertCount(2, $items);
        $this->assertSame($first->getKey(), $items[0]['company_product_id']);
        $this->assertSame($second->getKey(), $items[1]['company_product_id']);

        $component->call('create')->assertHasNoFormErrors();

        $this->assertDatabaseCount('valuations', 1);
        $this->assertDatabaseCount('valuation_items', 2);
    }

    public function test_commercial_user_can_open_resumen_dashboard_with_pending_items_and_drafts(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa Resumen S.A.C.');
        $user = $this->userWithCompanyRole($company, 'ventas');
        $client = $this->createClient($company);
        $product = $this->createProduct($company, '118.0000', 'PEN', '1.0000');
        app(SaveValuation::class)->handle($user, $this->valuationData($company, $client, $product));

        $this->actingAs($user)
            ->get('/cotizacion/resumen')
            ->assertOk();

        Filament::setCurrentPanel('cotizacion');
        Livewire::test(\App\Filament\Pages\Dashboard::class)
            ->assertSeeText('Valorizado este mes')
            ->assertSeeText('Pendientes de atención')
            ->assertSeeText('Mis borradores');
    }

    public function test_commercial_user_can_view_unlock_history_in_reports(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa Auditoría S.A.C.');
        $user = $this->userWithCompanyRole($company, 'ventas');
        $client = $this->createClient($company, 'Cliente Auditoría S.A.');
        $product = $this->createProduct($company, '118.0000', 'PEN', '1.0000');

        $data = $this->valuationData($company, $client, $product);
        app(SaveValuation::class)->handle($user, $data);

        $forcedData = $data;
        $forcedData['items'][0]['force_unlock'] = true;
        $forcedData['items'][0]['unlock_reason'] = 'Urgencia operativa solicitada por cliente';
        app(SaveValuation::class)->handle($user, $forcedData);

        $this->actingAs($user)
            ->get('/cotizacion/reportes?tab=desbloqueos')
            ->assertOk()
            ->assertSeeText('Urgencia operativa solicitada por cliente')
            ->assertSeeText('Cliente Auditoría S.A.')
            ->assertSeeText($user->name);
    }

    public function test_employees_see_only_their_own_records_while_area_supervisors_see_their_team_and_locks_stay_shared(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa Equipo S.A.C.');
        $employeeA = $this->userWithCompanyRole($company, 'ventas');
        $employeeB = $this->userWithCompanyRole($company, 'ventas');
        $client = $this->createClient($company, 'Cliente Compartido S.A.');
        $product = $this->createProduct($company, '118.0000', 'PEN', '1.0000');

        $valuationA = app(SaveValuation::class)->handle(
            $employeeA,
            $this->valuationData($company, $client, $product),
        );
        $quotationA = app(\App\Actions\Quotations\CreateQuotation::class)->handle($employeeA, $valuationA, [
            'quotation_number' => 'COT-TEAM-001',
            'currency' => 'PEN',
            'payment_method' => 'Contado',
        ]);

        // Employee B cannot view Employee A's valuation or quotation
        $this->assertFalse($employeeB->can('view', $valuationA));
        $this->assertFalse($employeeB->can('view', $quotationA));
        $this->assertSame(0, \App\Models\Valuation::query()->visibleTo($employeeB)->count());
        $this->assertSame(0, \App\Models\Quotation::query()->visibleTo($employeeB)->count());

        // Product lock remains shared between employees of the same company and client
        try {
            app(SaveValuation::class)->handle($employeeB, $this->valuationData($company, $client, $product));
            $this->fail('Se esperaba que el producto siguiera bloqueado para otro empleado.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.company_product_id', $exception->errors());
        }

        // Area supervisor with valuations.view_team sees Employee A's records
        $cotizacionArea = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $supervisorRole = Role::create([
            'name' => 'encargado_cotizacion',
            'guard_name' => 'web',
            'area_id' => $cotizacionArea->getKey(),
        ]);
        $supervisorRole->syncPermissions(['valuations.view', 'valuations.view_team']);
        $supervisor = User::factory()->create();
        $supervisor->assignRole($supervisorRole);

        $this->assertTrue($supervisor->can('view', $valuationA));
        $this->assertTrue($supervisor->can('view', $quotationA));
        $this->assertSame(1, \App\Models\Valuation::query()->visibleTo($supervisor)->count());
        $this->assertSame(1, \App\Models\Quotation::query()->visibleTo($supervisor)->count());
    }

    public function test_multiple_employees_can_save_valuations_concurrently_for_different_clients_without_interference(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa Simultánea S.A.C.');
        $employeeA = $this->userWithCompanyRole($company, 'ventas');
        $employeeB = $this->userWithCompanyRole($company, 'ventas');
        $clientA = $this->createClient($company, 'Cliente Alfa S.A.');
        $clientB = $this->createClient($company, 'Cliente Beta S.A.');
        $product = $this->createProduct($company, '118.0000', 'PEN', '1.0000');

        $valuationA = app(SaveValuation::class)->handle($employeeA, $this->valuationData($company, $clientA, $product));
        $valuationB = app(SaveValuation::class)->handle($employeeB, $this->valuationData($company, $clientB, $product));

        $this->assertSame($employeeA->id, (int) $valuationA->created_by);
        $this->assertSame($employeeB->id, (int) $valuationB->created_by);
        $this->assertSame([$valuationA->id], \App\Models\Valuation::query()->visibleTo($employeeA)->pluck('id')->all());
        $this->assertSame([$valuationB->id], \App\Models\Valuation::query()->visibleTo($employeeB)->pluck('id')->all());
    }

    public function test_employee_can_request_unlock_and_supervisor_authorizes_with_one_click(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = $this->createCompany('Empresa Autorización S.A.C.');
        $employee = $this->userWithCompanyRole($company, 'ventas');
        $client = $this->createClient($company, 'Cliente Bloqueado S.A.');
        $product = $this->createProduct($company, '118.0000', 'PEN', '1.0000');

        $cotizacionArea = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $supervisorRole = Role::create([
            'name' => 'encargado_notificaciones',
            'guard_name' => 'web',
            'area_id' => $cotizacionArea->getKey(),
        ]);
        $supervisorRole->syncPermissions(['valuations.view', 'valuations.view_team', 'valuations.create']);
        $supervisor = User::factory()->create();
        $supervisor->assignRole($supervisorRole);

        $data = $this->valuationData($company, $client, $product);
        app(SaveValuation::class)->handle($employee, $data);

        $request = app(\App\Actions\Valuations\RequestProductUnlock::class)->handle(
            $employee,
            $company->id,
            $client->id,
            $product->id,
            'El cliente solicitó un ajuste urgente de precio',
        );

        $this->assertSame('pending', $request->status);
        $this->assertDatabaseCount('notifications', 1);
        $notification = $supervisor->notifications()->firstOrFail();
        $this->assertSame('Solicitud de desbloqueo', $notification->data['title']);

        $this->actingAs($supervisor)
            ->get(route('cotizacion.unlock-requests.approve', $request))
            ->assertRedirect(route('filament.cotizacion.pages.reportes', ['tab' => 'desbloqueos']));

        $this->assertSame('approved', $request->refresh()->status);
        $this->assertSame($supervisor->id, (int) $request->approved_by);

        $unlockedValuation = app(SaveValuation::class)->handle($employee, $data);
        $this->assertNotNull($request->refresh()->consumed_by_valuation_id);
        $this->assertSame($unlockedValuation->id, (int) $request->consumed_by_valuation_id);
        $this->assertDatabaseCount('product_unlocks', 1);
    }

    /**
     * @param  array<string, mixed>  $itemOverrides
     * @return array<string, mixed>
     */
    private function valuationData(
        Company $company,
        CompanyClient $client,
        CompanyProduct $product,
        array $itemOverrides = [],
    ): array {
        return [
            'company_id' => $company->id,
            'company_client_id' => $client->id,
            'exchange_rate' => '3.750000',
            'items' => [
                [
                    'company_product_id' => $product->id,
                    'quantity' => '2',
                    ...$itemOverrides,
                ],
            ],
        ];
    }
}

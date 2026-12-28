<?php

namespace Tests\Feature;

use App\Actions\Quotations\ChangeQuotationStatus;
use App\Actions\Quotations\CreateQuotation;
use App\Actions\Valuations\SaveValuation;
use App\Exports\QuotationExport;
use App\Exports\ValuationExport;
use App\Filament\Resources\Quotations\Pages\ListQuotations;
use App\Filament\Resources\Quotations\Pages\ViewQuotation;
use App\Filament\Resources\Valuations\Pages\CreateValuation;
use App\Filament\Resources\Valuations\Pages\ListValuations;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\QuotationSetting;
use App\Models\User;
use App\Models\Valuation;
use App\Models\ValuationDraft;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QuotationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_currency_specific_quotation_with_company_and_delivery_snapshots(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $company->update([
            'legal_name' => 'Emisor histórico',
            'tax_id' => '20123456789',
            'primary_color' => '#123456',
        ]);
        $valuation = $this->saveValuation($user, $company, $client, [$product]);

        $quotation = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-001',
            'currency' => 'USD',
            'payment_method' => 'Transferencia',
            'validity_days' => 15,
            'payment_due_days' => 30,
            'delivery_term' => '5 días hábiles',
            'request_number' => 'REQ-22',
            'delivery_responsible' => 'Ana Pérez',
        ]);

        $this->assertSame('COT-001', $quotation->quotation_number);
        $this->assertSame('USD', $quotation->currency);
        $this->assertSame('Emisor histórico', $quotation->issuer_name);
        $this->assertSame('20123456789', $quotation->issuer_tax_id);
        $this->assertSame('#123456', $quotation->issuer_primary_color);
        $this->assertSame($valuation->client_delivery_address, $quotation->delivery_address);
        $this->assertSame('Transferencia', $quotation->payment_method);
        $this->assertSame(15, $quotation->validity_days);
        $this->assertDatabaseHas('quotations', [
            'id' => $quotation->id,
            'company_id' => $company->id,
            'valuation_id' => $valuation->id,
            'created_by' => $user->id,
        ]);
    }

    public function test_it_enforces_the_twenty_product_limit_and_company_scoped_create_permission(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $products = [$product];

        for ($index = 2; $index <= 21; $index++) {
            $masterProduct = MasterProduct::query()->create([
                'type' => 'product',
                'code' => 'P-'.$index,
                'description' => 'Producto '.$index,
                'unit_of_measure' => 'UND',
                'unit_weight' => '1.0000',
            ]);
            $products[] = CompanyProduct::query()->create([
                'company_id' => $company->id,
                'master_product_id' => $masterProduct->id,
                'price' => '118.0000',
                'currency' => 'PEN',
            ]);
        }

        $valuation = $this->saveValuation($user, $company, $client, $products);

        try {
            app(CreateQuotation::class)->handle($user, $valuation, [
                'quotation_number' => 'COT-021',
                'currency' => 'PEN',
                'payment_method' => 'Transferencia',
            ]);
            $this->fail('A quotation cannot contain more than twenty valuation lines.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('valuation', $exception->errors());
            $this->assertDatabaseCount('quotations', 0);
        }

        $otherCompany = $this->createCompany('Otra empresa');
        $readOnlyRole = Role::query()->create([
            'name' => 'lector_valorizaciones',
            'guard_name' => 'web',
            'area_id' => Area::query()->where('nombre', 'Cotización')->valueOrFail('id'),
        ]);
        $readOnlyRole->givePermissionTo(Permission::findByName('valuations.view', 'web'));
        $salesRole = Role::query()
            ->where('name', 'ventas')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $readOnlyArea = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $salesArea = Area::query()->where('nombre', 'Compras')->firstOrFail();
        $salesRole->update(['area_id' => $salesArea->getKey()]);
        $readOnlyUser = User::factory()->create();

        $readOnlyUser->assignRole($readOnlyRole);
        $readOnlyUser->assignRole($salesRole);
        $readOnlyArea->companies()->syncWithoutDetaching([$company->getKey()]);
        $salesArea->companies()->syncWithoutDetaching([$otherCompany->getKey()]);

        try {
            app(CreateQuotation::class)->handle($readOnlyUser, $valuation, [
                'quotation_number' => 'COT-READONLY',
                'currency' => 'PEN',
                'payment_method' => 'Transferencia',
            ]);
            $this->fail('Create permission from another company must not grant quotation access.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('quotations', 0);
        }
    }

    public function test_pen_amounts_display_cents_without_rounding_stored_or_exported_values(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $product->update(['price' => '374.4970']);
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $quotation = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-PEN',
            'currency' => 'PEN',
            'payment_method' => 'Transferencia',
        ]);
        $this->assertSame('374.4970', $valuation->items->first()->unit_price_pen);
        $this->assertSame('748.9940', $valuation->total_pen);
        $this->actingAs($user);
        foreach (['valorizaciones/'.$valuation->id, 'cotizaciones/'.$quotation->id] as $path) {
            $this->get('/cotizacion/'.$path)->assertOk()
                ->assertSeeText('374.50')
                ->assertSeeText('748.99')
                ->assertDontSeeText('374.4970')
                ->assertDontSeeText('748.9940');
        }

        $file = tempnam(sys_get_temp_dir(), 'junova-pen');
        try {
            foreach ([[new ValuationExport($valuation), 'D11', 'B14'], [new QuotationExport($quotation), 'D22', 'B25']] as [$export, $unit, $total]) {
                file_put_contents($file, Excel::raw($export, 'Xlsx'));
                $sheet = (new Xlsx)->load($file)->getActiveSheet();
                $this->assertSame(374.497, $sheet->getCell($unit)->getValue());
                $this->assertSame('374.50', $sheet->getCell($unit)->getFormattedValue());
                $this->assertSame('748.99', $sheet->getCell($total)->getFormattedValue());
            }
        } finally {
            unlink($file);
        }
    }

    public function test_authorized_users_can_download_documents_but_other_companies_receive_not_found(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $quotation = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-DOWNLOAD',
            'currency' => 'PEN',
            'payment_method' => 'Transferencia',
        ]);

        $this->actingAs($user)
            ->get(route('cotizacion.exports.quotations.pdf', $quotation))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get(route('cotizacion.exports.quotations.excel', $quotation))
            ->assertDownload('cotizacion-COT-DOWNLOAD.xlsx');

        $this->actingAs($user)
            ->get(route('cotizacion.exports.valuations.excel', $valuation))
            ->assertDownload('valorizacion-'.$valuation->getKey().'.xlsx');

        $this->actingAs($user)
            ->get('/cotizacion/cotizaciones')
            ->assertOk();

        $this->actingAs($user)
            ->get('/cotizacion/cotizaciones/'.$quotation->getKey())
            ->assertOk();

        $this->actingAs($user)
            ->get('/cotizacion/cotizaciones/crear')
            ->assertNotFound();

        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)
            ->get(route('cotizacion.exports.quotations.excel', $quotation))
            ->assertNotFound();
    }

    /**
     * @return array{Company, CompanyClient, CompanyProduct, User}
     */
    public function test_commercial_filters_combine_company_author_dates_and_currency(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $quotation = app(CreateQuotation::class)->handle($user, $valuation, [
            'quotation_number' => 'COT-100',
            'currency' => 'USD',
            'payment_method' => 'Transferencia',
        ]);
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(ListQuotations::class)
            ->call('loadTable')
            ->filterTable('company_id', $company->id)
            ->filterTable('created_by', $user->id)
            ->filterTable('currency', 'USD')
            ->assertCanSeeTableRecords([$quotation])
            ->filterTable('currency', 'PEN')
            ->assertCanNotSeeTableRecords([$quotation]);

        $day = $valuation->valued_at->toDateString();
        Livewire::test(ListValuations::class)
            ->call('loadTable')
            ->filterTable('period', ['from' => $day, 'until' => $day])
            ->assertCanSeeTableRecords([$valuation])
            ->filterTable('period', ['from' => null, 'until' => today()->subDay()->toDateString()])
            ->assertCanNotSeeTableRecords([$valuation]);
    }

    public function test_versions_duplicates_history_and_expiry(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');
        $terms = ['quotation_number' => 'Q-51', 'currency' => 'PEN', 'payment_method' => 'Contado', 'validity_days' => 3];
        $quote = app(CreateQuotation::class)->handle($user, $valuation, $terms);
        $page = ViewQuotation::class;
        Livewire::test($page, ['record' => $quote->id])->assertActionVisible('changeStatus')
            ->callAction('changeStatus', data: ['status' => 'sent', 'note' => 'En persona'])->assertHasNoActionErrors();
        $this->assertSame('sent', $quote->refresh()->status);
        Livewire::test($page, ['record' => $quote->id])
            ->callAction('revise', data: ['payment_method' => 'Crédito'])->assertHasNoActionErrors();
        $second = $quote->series()->first();
        $this->assertSame('replaced', $quote->refresh()->status);
        $this->assertSame('Contado', $quote->payment_method);
        $this->assertSame('Q-51-V2', $second->quotation_number);
        $this->assertSame('Crédito', $second->payment_method);
        Livewire::test($page, ['record' => $second->id])->assertSeeText('Q-51')
            ->assertActionHidden('duplicate');
        $this->assertCount(3, $quote->events);
        $this->travel(4)->days();
        $this->assertSame('expired', $second->commercialStatus());
        $this->assertSame([], $second->transitions());
        Livewire::test(ListQuotations::class)->call('loadTable')->filterTable('status', 'expired')
            ->assertCanSeeTableRecords([$second])->assertCanNotSeeTableRecords([$quote]);
    }

    public function test_backdated_documents_and_any_new_quotation_restart_the_block_at_registration(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $this->freezeTime();
        $data = [
            'company_id' => $company->id,
            'company_client_id' => $client->id,
            'exchange_rate' => '3.494',
            'valued_at' => today()->subDays(30)->toDateString(),
            'items' => [['company_product_id' => $product->id, 'quantity' => 1]],
        ];
        $save = app(SaveValuation::class);
        $first = $save->handle($user, $data);
        $this->assertSame($data['valued_at'], $first->valued_at->toDateString());
        $this->assertTrue($first->created_at->isToday());
        try {
            $save->handle($user, $data);
            $this->fail('Una fecha anterior no debe evitar el bloqueo.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('items.0.company_product_id', $error->errors());
        }
        $this->travel(11)->days();
        $second = $save->handle($user, $data);
        $this->travel(9)->days();
        $terms = [
            'issued_at' => today()->subDays(5)->toDateString(),
            'currency' => 'PEN', 'payment_method' => 'Contado', 'validity_days' => 15,
        ];
        $creator = app(CreateQuotation::class);
        $quote = $creator->handle($user, $first, ['quotation_number' => 'COT-1'] + $terms);
        $this->assertSame('draft', $quote->status);
        $this->assertSame($terms['issued_at'], $quote->issued_at->toDateString());
        $this->assertTrue($quote->expires_on->isSameDay(today()->addDays(10)));
        $this->travel(8)->days();
        $creator->handle($user, $first, ['quotation_number' => 'COT-2'] + $terms, $quote);
        $this->travel(3)->days();
        try {
            $save->handle($user, $data);
            $this->fail('La segunda cotización debe reiniciar el plazo.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('items.0.company_product_id', $error->errors());
        }
        $data['items'][0] += ['force_unlock' => true, 'unlock_reason' => 'Nueva solicitud del cliente'];
        $saved = $save->handle($user, $data);
        $this->assertDatabaseHas('product_unlocks', [
            'previous_valuation_id' => $first->id,
            'valuation_id' => $saved->id,
            'unlocked_at' => now()->toDateTimeString(),
        ]);
    }

    public function test_future_commercial_dates_are_rejected_on_the_server(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $future = today()->addDay()->toDateString();
        try {
            app(SaveValuation::class)->handle($user, [
                'company_id' => $company->id, 'company_client_id' => $client->id,
                'exchange_rate' => '3.494', 'valued_at' => $future,
                'items' => [['company_product_id' => $product->id, 'quantity' => 1]],
            ]);
            $this->fail('Se aceptó una valorización futura.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('valued_at', $error->errors());
        }
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        try {
            app(CreateQuotation::class)->handle($user, $valuation, [
                'quotation_number' => 'FUTURA', 'currency' => 'PEN',
                'payment_method' => 'Contado', 'issued_at' => $future,
            ]);
            $this->fail('Se aceptó una cotización futura.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('issued_at', $error->errors());
        }
        $this->assertDatabaseCount('quotations', 0);
    }

    public function test_drafts_are_private_recoverable_and_cleared_on_save(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $product->masterProduct->update(['rubro' => 'ferreteria', 'product_category' => 'GENERAL']);
        QuotationSetting::current()->update(['exchange_rate' => '3.750000']);
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');
        $page = CreateValuation::class;
        $form = Livewire::test($page)
            ->set('data.company_id', $company->id)
            ->set('data.valued_at', today()->subDay()->toDateString())
            ->set('data.company_client_id', $client->id)
            ->set('data.items', [[
                'rubro' => 'ferreteria', 'product_category' => 'GENERAL',
                'company_product_id' => $product->id, 'quantity' => '2', 'spare_parts' => [],
            ]]);
        $draft = ValuationDraft::sole();
        $this->assertSame($draft->id, $form->get('draftId'));
        $this->assertSame('2', $draft->payload['items'][0]['quantity']);
        $this->assertDatabaseCount('valuations', 0);
        $other = User::factory()->create();
        $other->assignRole('super_admin');
        $this->actingAs($other);
        $this->get('/cotizacion/valorizaciones/crear?borrador='.$draft->id)->assertNotFound();
        $this->actingAs($user);
        Livewire::test(ListValuations::class)->assertActionVisible('drafts');
        $resumed = Livewire::withQueryParams(['borrador' => $draft->id])->test($page)
            ->assertSet('data.valued_at', today()->subDay()->toDateString())
            ->assertSet('data.company_client_id', $client->id);
        $resumed->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseCount('valuation_drafts', 0);
        $saved = Valuation::sole();
        $form->set('data.items.0.quantity', '5')->assertSet('conflict', true);
        Livewire::withQueryParams(['duplicar' => $saved->id])->test($page)
            ->assertSet('data.valued_at', today()->toDateString())
            ->assertSet('data.company_id', $company->id)
            ->callAction('saveDraft')->assertHasNoActionErrors();
        $this->assertDatabaseCount('valuation_drafts', 1);
    }

    public function test_status_permissions_rejection_reason_and_closed_approval(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $terms = ['quotation_number' => 'Q-90', 'currency' => 'PEN', 'payment_method' => 'Contado'];
        $quote = app(CreateQuotation::class)->handle($user, $valuation, $terms);
        $change = app(ChangeQuotationStatus::class);
        $role = Role::create(['name' => 'lector_comercial_prueba', 'guard_name' => 'web', 'area_id' => $user->roles()->first()->area_id]);
        $role->givePermissionTo(['valuations.view', 'valuations.view_team']);
        $reader = User::factory()->create();
        $reader->assignRole($role);
        $this->assertTrue($reader->can('view', $quote));
        try {
            $change->handle($reader, $quote, 'approved');
            $this->fail('A reader cannot approve a quotation.');
        } catch (AuthorizationException) {
            $this->assertSame('draft', $quote->refresh()->status);
        }
        try {
            $change->handle($user, $quote, 'rejected');
            $this->fail('A rejection must have a reason.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('note', $error->errors());
        }
        $change->handle($user, $quote, 'sent');
        $change->handle($user, $quote, 'negotiating');
        $change->handle($user, $quote, 'approved');
        $this->assertSame([], $quote->refresh()->transitions());
        $this->expectException(ValidationException::class);
        app(CreateQuotation::class)->handle($user, $valuation, ['quotation_number' => 'Q-91'] + $terms, $quote);
    }

    public function test_valuation_cannot_have_duplicate_independent_quotations(): void
    {
        $this->seed(AccessControlSeeder::class);
        [$company, $client, $product, $user] = $this->commercialSetup();
        $valuation = $this->saveValuation($user, $company, $client, [$product]);
        $terms = ['currency' => 'PEN', 'payment_method' => 'Contado'];

        app(CreateQuotation::class)->handle($user, $valuation, ['quotation_number' => 'Q-UNICA-1'] + $terms);

        try {
            app(CreateQuotation::class)->handle($user, $valuation, ['quotation_number' => 'Q-UNICA-2'] + $terms);
            $this->fail('Se permitió crear una segunda cotización independiente para la misma valorización.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('valuation', $exception->errors());
        }

        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');
        Livewire::test(\App\Filament\Resources\Valuations\Pages\ViewValuation::class, ['record' => $valuation->id])
            ->assertActionHidden('createQuotation');
    }

    private function commercialSetup(): array
    {
        $company = $this->createCompany('Empresa de prueba');
        $masterClient = MasterClient::query()->create([
            'legal_name' => 'Destinatario de prueba',
            'tax_id' => '20987654321',
            'fiscal_address' => 'Av. Comercio 100',
        ]);
        $client = CompanyClient::query()->create([
            'company_id' => $company->id,
            'master_client_id' => $masterClient->id,
            'delivery_address' => 'Almacén central',
        ]);
        $masterProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'PRODUCT-01',
            'description' => 'Producto de prueba',
            'unit_of_measure' => 'UND',
            'unit_weight' => '1.2500',
        ]);
        $product = CompanyProduct::query()->create([
            'company_id' => $company->id,
            'master_product_id' => $masterProduct->id,
            'price' => '118.0000',
            'currency' => 'PEN',
        ]);
        $user = User::factory()->create();

        $role = Role::query()
            ->where('name', 'ventas')
            ->where('guard_name', 'web')
            ->firstOrFail();
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $role->update(['area_id' => $area->getKey()]);
        $user->assignRole($role);
        $area->companies()->attach($company);

        return [$company, $client, $product, $user];
    }

    private function createCompany(string $name): Company
    {
        return Company::query()->create(['legal_name' => $name]);
    }

    /**
     * @param  array<int, CompanyProduct>  $products
     */
    private function saveValuation(User $user, Company $company, CompanyClient $client, array $products): Valuation
    {
        return app(SaveValuation::class)->handle($user, [
            'company_id' => $company->id,
            'company_client_id' => $client->id,
            'exchange_rate' => '3.750000',
            'items' => collect($products)->map(fn (CompanyProduct $product): array => [
                'company_product_id' => $product->id,
                'quantity' => '2.0000',
            ])->all(),
        ]);
    }
}

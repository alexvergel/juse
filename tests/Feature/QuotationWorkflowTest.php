<?php

namespace Tests\Feature;

use App\Actions\Quotations\CreateQuotation;
use App\Actions\Valuations\SaveValuation;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyProduct;
use App\Models\MasterClient;
use App\Models\MasterProduct;
use App\Models\User;
use App\Models\Valuation;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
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

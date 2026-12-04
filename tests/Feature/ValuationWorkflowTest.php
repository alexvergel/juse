<?php

namespace Tests\Feature;

use App\Actions\Valuations\SaveValuation;
use App\Filament\Resources\Valuations\ValuationResource;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyMembership;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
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
        $client->update(['legal_name' => 'Destinatario actualizado']);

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
        CompanyMembership::query()->create([
            'company_id' => $otherCompany->id,
            'user_id' => $user->id,
            'role_id' => Role::findByName('ventas', 'web')->id,
        ]);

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

    public function test_only_users_with_unlock_permission_can_override_a_block_and_the_reason_is_audited(): void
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
            $action->handle($user, $forcedData);
            $this->fail('A user without the unlock permission must not override a product block.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('valuations', 1);
            $this->assertDatabaseCount('product_unlocks', 0);
        }

        $adminRole = Role::findByName('admin_empresa', 'web');
        $user->companyMemberships()->where('company_id', $company->id)->update(['role_id' => $adminRole->id]);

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

    public function test_filament_exposes_valuation_history_and_creation_to_super_admin(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);
        Filament::setCurrentPanel('admin');

        $this->get('/admin/company-clients')->assertOk();
        $this->get('/admin/company-clients/create')->assertOk();
        $this->get('/admin/valuations')->assertOk();
        $this->get('/admin/valuations/create')->assertOk();
        $this->assertSame([], ValuationResource::getEloquentQuery()->pluck('id')->all());
    }

    private function createCompany(string $name): Company
    {
        return Company::query()->create([
            'legal_name' => $name,
        ]);
    }

    private function createClient(Company $company, string $name = 'Destinatario de prueba'): CompanyClient
    {
        return CompanyClient::query()->create([
            'company_id' => $company->id,
            'legal_name' => $name,
            'tax_id' => fake()->unique()->numerify('###########'),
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

    private function userWithCompanyRole(Company $company, string $roleName): User
    {
        $user = User::factory()->create();

        CompanyMembership::query()->create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'role_id' => Role::findByName($roleName, 'web')->id,
        ]);

        return $user;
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

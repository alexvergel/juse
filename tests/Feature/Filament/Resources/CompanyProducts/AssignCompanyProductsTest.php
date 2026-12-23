<?php

namespace Tests\Feature\Filament\Resources\CompanyProducts;

use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Filament\Resources\CompanyProducts\Pages\AssignCompanyProducts;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssignCompanyProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_list_keeps_its_existing_subheading_with_the_page_icon(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get(CompanyProductResource::getUrl('index'))
            ->assertOk()
            ->assertSee('fi-page-heading-icon', false)
            ->assertSeeText('Consulta los productos asignados a las empresas, su precio unitario y estado de disponibilidad.')
            ->assertDontSee('fi-page-heading-subheading', false);
    }

    public function test_assignment_screen_shows_existing_products_and_a_company_products_link(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa con asignaciones']);
        $masterProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'FER-ASIG-001',
            'rubro' => 'ferreteria',
            'family' => 'Herramientas',
            'description' => 'Producto asignado',
            'price_pen' => 25,
        ]);
        CompanyProduct::query()->create([
            'company_id' => $company->getKey(),
            'master_product_id' => $masterProduct->getKey(),
            'price' => 25,
            'currency' => 'PEN',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(AssignCompanyProducts::class)
            ->set('companyId', (string) $company->getKey())
            ->assertSeeText('Productos asignados a Empresa con asignaciones:')
            ->assertSeeText('1')
            ->assertSee(CompanyProductResource::getUrl('company-products', ['company' => $company->getKey()]), false)
            ->assertSee('wire:navigate', false);
    }

    public function test_assignment_quantity_is_capped_to_available_products_and_can_be_selected(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa con pocos productos']);

        foreach (range(1, 3) as $index) {
            MasterProduct::query()->create([
                'type' => 'product',
                'code' => sprintf('FER-CANTIDAD-%02d', $index),
                'rubro' => 'ferreteria',
                'family' => 'Herramientas',
                'description' => "Producto {$index}",
                'price_pen' => 25,
            ]);
        }

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $page = Livewire::test(AssignCompanyProducts::class)
            ->set('companyId', (string) $company->getKey())
            ->set('rubro', 'ferreteria')
            ->assertSeeText('Cantidad de productos')
            ->assertSeeText('Elige entre 1 y 3 productos disponibles para esta empresa y rubro.')
            ->assertSet('quantity', '3')
            ->set('quantity', '2')
            ->call('generateSelection')
            ->assertHasNoErrors();

        $this->assertCount(2, $page->get('previewProductIds'));
    }

    public function test_admin_can_review_and_assign_products_balanced_by_family_without_changing_master_catalog(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa destinataria']);

        foreach (['Herramientas', 'Fijaciones', 'Seguridad'] as $familyIndex => $family) {
            for ($productIndex = 1; $productIndex <= 4; $productIndex++) {
                MasterProduct::query()->create([
                    'type' => 'product',
                    'code' => sprintf('FAM-%d-%02d', $familyIndex, $productIndex),
                    'rubro' => 'ferreteria',
                    'family' => $family,
                    'description' => "{$family} {$productIndex}",
                    'price_pen' => 10 + ($familyIndex * 10) + $productIndex,
                ]);
            }
        }

        $masterProductsBefore = MasterProduct::query()
            ->orderBy('id')
            ->get()
            ->toArray();
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $page = Livewire::test(AssignCompanyProducts::class)
            ->set('companyId', (string) $company->getKey())
            ->set('rubro', 'ferreteria')
            ->set('quantity', '6')
            ->call('generateSelection')
            ->assertHasNoErrors();

        $selectedIds = $page->get('previewProductIds');
        $this->assertCount(6, $selectedIds);
        $this->assertDatabaseCount('company_products', 0);

        $familyCounts = MasterProduct::query()
            ->whereKey($selectedIds)
            ->get()
            ->countBy('family')
            ->sortKeys()
            ->values()
            ->all();
        $this->assertSame([2, 2, 2], $familyCounts);

        $page->call('confirmAssignment')
            ->assertHasNoErrors()
            ->assertSet('previewProductIds', []);

        $assignments = CompanyProduct::query()
            ->where('company_id', $company->getKey())
            ->with('masterProduct')
            ->get();

        $this->assertCount(6, $assignments);
        foreach ($assignments as $assignment) {
            $this->assertSame('PEN', $assignment->currency);
            $this->assertSame($assignment->masterProduct->price_pen, $assignment->price);
        }

        $this->assertSame(
            $masterProductsBefore,
            MasterProduct::query()->orderBy('id')->get()->toArray(),
        );
    }

    public function test_admin_cannot_generate_a_selection_larger_than_available_inventory(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa con inventario limitado']);
        MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'FER-DISP-001',
            'rubro' => 'ferreteria',
            'family' => 'Herramientas',
            'description' => 'Producto disponible',
            'price_pen' => 25,
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(AssignCompanyProducts::class)
            ->set('companyId', (string) $company->getKey())
            ->set('rubro', 'ferreteria')
            ->set('quantity', '2')
            ->call('generateSelection')
            ->assertHasErrors(['quantity'])
            ->assertSet('previewProductIds', []);

        $this->assertDatabaseCount('company_products', 0);
    }

    public function test_confirmation_rejects_products_that_became_unavailable_after_preview(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa con selección obsoleta']);
        $products = collect(range(1, 3))
            ->map(fn (int $index): MasterProduct => MasterProduct::query()->create([
                'type' => 'product',
                'code' => sprintf('FER-OBSOLETO-%02d', $index),
                'rubro' => 'ferreteria',
                'family' => 'Herramientas',
                'description' => "Producto {$index}",
                'price_pen' => 15 + $index,
            ]));

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $page = Livewire::test(AssignCompanyProducts::class)
            ->set('companyId', (string) $company->getKey())
            ->set('rubro', 'ferreteria')
            ->set('quantity', '2')
            ->call('generateSelection')
            ->assertHasNoErrors();

        $selectedIds = $page->get('previewProductIds');
        CompanyProduct::query()->create([
            'company_id' => $company->getKey(),
            'master_product_id' => $selectedIds[0],
            'price' => 999,
            'currency' => 'PEN',
        ]);

        $page->call('confirmAssignment')
            ->assertHasErrors(['previewProductIds']);

        $this->assertDatabaseCount('company_products', 1);
        $this->assertCount(3, $products);
        $this->assertDatabaseCount('master_products', 3);
    }

    public function test_user_without_company_catalog_management_permission_cannot_open_assignment_page(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('catalog_manager');

        $this->actingAs($user)
            ->get('/administracion/productos/asignar')
            ->assertForbidden();
    }
}

<?php

namespace Tests\Feature\Filament\Resources\CompanyProducts;

use App\Filament\Resources\CompanyProducts\CompanyProductResource;
use App\Filament\Resources\CompanyProducts\Pages\ListCompanyProducts;
use App\Filament\Resources\CompanyProducts\Pages\ViewCompanyProducts;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyProductsResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_page_lists_companies_before_their_assigned_products(): void
    {
        $companyIds = [];

        foreach ([
            'Empresa Alfa' => 'EPP-ALFA-001',
            'Empresa Beta' => 'EPP-BETA-001',
        ] as $companyName => $productCode) {
            $company = Company::query()->create(['legal_name' => $companyName]);
            $masterProduct = MasterProduct::query()->create([
                'type' => 'product',
                'code' => $productCode,
                'rubro' => 'ferreteria',
                'product_category' => 'LENTES DE SEGURIDAD',
                'description' => 'Lentes de seguridad',
                'unit_of_measure' => 'UND',
            ]);
            CompanyProduct::query()->create([
                'company_id' => $company->getKey(),
                'master_product_id' => $masterProduct->getKey(),
                'price' => '25.0000',
                'currency' => 'PEN',
            ]);
            $companyIds[$companyName] = $company->getKey();
        }

        $user = User::factory()->create();
        $user->assignRole(Role::query()->create([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]));
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        $page = Livewire::test(ListCompanyProducts::class)
            ->assertOk()
            ->assertSeeText('Empresa Alfa')
            ->assertSeeText('Empresa Beta')
            ->assertSeeText('Asignar productos')
            ->assertDontSeeText('Asignar un producto')
            ->assertSeeText('Productos asignados')
            ->assertSeeText('Disponibles')
            ->assertSeeText('Ver productos')
            ->assertSee(CompanyProductResource::getUrl('company-products', ['company' => $companyIds['Empresa Alfa']]), false)
            ->assertSee(CompanyProductResource::getUrl('company-products', ['company' => $companyIds['Empresa Beta']]), false)
            ->assertSee('wire:navigate', false)
            ->assertDontSeeText('EPP-ALFA-001')
            ->assertDontSeeText('EPP-BETA-001')
            ->assertSeeText('2 empresas');
    }

    public function test_company_directory_pagination_uses_spa_navigation(): void
    {
        foreach (range(1, 13) as $number) {
            $company = Company::query()->create(['legal_name' => "Empresa {$number}"]);
            $masterProduct = MasterProduct::query()->create([
                'type' => 'product',
                'code' => "EPP-{$number}",
                'rubro' => 'ferreteria',
                'description' => "Producto {$number}",
                'unit_of_measure' => 'UND',
            ]);
            CompanyProduct::query()->create([
                'company_id' => $company->getKey(),
                'master_product_id' => $masterProduct->getKey(),
                'price' => '25.0000',
                'currency' => 'PEN',
            ]);
        }

        $user = User::factory()->create();
        $user->assignRole(Role::query()->create([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]));
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(ListCompanyProducts::class)
            ->assertOk()
            ->assertSee('page=2" wire:navigate', false);
    }

    public function test_company_products_page_lists_only_products_for_the_selected_company(): void
    {
        $companies = [];

        foreach ([
            'Empresa Alfa' => 'EPP-ALFA-001',
            'Empresa Beta' => 'EPP-BETA-001',
        ] as $companyName => $productCode) {
            $company = Company::query()->create(['legal_name' => $companyName]);
            $masterProduct = MasterProduct::query()->create([
                'type' => 'product',
                'code' => $productCode,
                'rubro' => 'ferreteria',
                'product_category' => 'LENTES DE SEGURIDAD',
                'description' => $companyName,
                'unit_of_measure' => 'UND',
            ]);
            CompanyProduct::query()->create([
                'company_id' => $company->getKey(),
                'master_product_id' => $masterProduct->getKey(),
                'price' => '25.0000',
                'currency' => 'PEN',
            ]);
            $companies[$companyName] = $company;
        }

        $user = User::factory()->create();
        $user->assignRole(Role::query()->create([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]));
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(ViewCompanyProducts::class, ['company' => $companies['Empresa Alfa']->getKey()])
            ->assertOk()
            ->assertSeeText('Empresa Alfa')
            ->assertSeeText('EPP-ALFA-001')
            ->assertDontSeeText('EPP-BETA-001');
    }

    public function test_authorized_user_can_open_products_for_a_company_in_their_area(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = Company::query()->create(['legal_name' => 'Empresa de ventas']);
        $role = Role::query()->where('name', 'ventas')->firstOrFail();
        $role->area->companies()->attach($company);
        $user = User::factory()->create();
        $user->assignRole($role);
        $masterProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'VENTAS-001',
            'rubro' => 'ferreteria',
            'description' => 'Producto visible',
            'unit_of_measure' => 'UND',
        ]);
        CompanyProduct::query()->create([
            'company_id' => $company->getKey(),
            'master_product_id' => $masterProduct->getKey(),
            'price' => '25.0000',
            'currency' => 'PEN',
        ]);
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        $this->get(CompanyProductResource::getUrl('company-products', ['company' => $company->getKey()]))
            ->assertOk()
            ->assertSeeText('VENTAS-001');
    }

    public function test_user_cannot_open_products_for_a_company_outside_their_area_scope(): void
    {
        $this->seed(AccessControlSeeder::class);
        $visibleCompany = Company::query()->create(['legal_name' => 'Empresa visible']);
        $restrictedCompany = Company::query()->create(['legal_name' => 'Empresa restringida']);
        $role = Role::query()->where('name', 'ventas')->firstOrFail();
        $role->area->companies()->attach($visibleCompany);
        $user = User::factory()->create();
        $user->assignRole($role);

        foreach ([
            [$visibleCompany, 'VISIBLE-001'],
            [$restrictedCompany, 'RESTRINGIDO-001'],
        ] as [$company, $code]) {
            $masterProduct = MasterProduct::query()->create([
                'type' => 'product',
                'code' => $code,
                'rubro' => 'ferreteria',
                'description' => $code,
                'unit_of_measure' => 'UND',
            ]);
            CompanyProduct::query()->create([
                'company_id' => $company->getKey(),
                'master_product_id' => $masterProduct->getKey(),
                'price' => '25.0000',
                'currency' => 'PEN',
            ]);
        }

        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        $this->get(CompanyProductResource::getUrl('company-products', ['company' => $restrictedCompany->getKey()]))
            ->assertNotFound();
    }

    public function test_products_table_distinguishes_registration_type_from_product_type(): void
    {
        $company = Company::query()->create(['legal_name' => 'Empresa de prueba']);
        $masterProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'EPP-LENS-001',
            'rubro' => 'ferreteria',
            'product_category' => 'LENTES DE SEGURIDAD',
            'description' => 'Lentes de seguridad',
            'unit_of_measure' => 'UND',
        ]);
        CompanyProduct::query()->create([
            'company_id' => $company->getKey(),
            'master_product_id' => $masterProduct->getKey(),
            'price' => '25.0000',
            'currency' => 'PEN',
        ]);
        $user = User::factory()->create();
        $user->assignRole(Role::query()->create([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]));
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(ViewCompanyProducts::class, ['company' => $company->getKey()])
            ->assertOk()
            ->assertSeeText('Producto')
            ->assertSeeText('LENTES DE SEGURIDAD');
    }

    public function test_product_card_formats_usd_amount_without_sole_currency_symbol(): void
    {
        $company = Company::query()->create(['legal_name' => 'Empresa dólar']);
        $masterProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'USD-001',
            'rubro' => 'tecnologia_ti',
            'product_category' => 'EQUIPOS',
            'description' => 'Equipo tecnológico',
            'unit_of_measure' => 'UND',
        ]);
        CompanyProduct::query()->create([
            'company_id' => $company->getKey(),
            'master_product_id' => $masterProduct->getKey(),
            'price' => '125.5000',
            'currency' => 'USD',
        ]);
        $user = User::factory()->create();
        $user->assignRole(Role::query()->create([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]));
        $this->actingAs($user);
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(ViewCompanyProducts::class, ['company' => $company->getKey()])
            ->assertOk()
            ->assertSeeText('Empresa dólar')
            ->assertSeeText('$')
            ->assertSeeText('125.50')
            ->assertSeeText('USD')
            ->assertDontSeeText('S/ 125.50');
    }
}

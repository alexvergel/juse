<?php

namespace Tests\Feature\Filament\Resources\CompanyProducts;

use App\Filament\Resources\CompanyProducts\Pages\ListCompanyProducts;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CompanyProductsResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_page_lists_companies_before_their_assigned_products(): void
    {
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
            ->assertSeeText('EPP-ALFA-001')
            ->assertSeeText('EPP-BETA-001')
            ->assertSeeText('2 empresas');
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

        Livewire::test(ListCompanyProducts::class)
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

        Livewire::test(ListCompanyProducts::class)
            ->assertOk()
            ->assertSeeText('Empresa dólar')
            ->assertSeeText('$')
            ->assertSeeText('125.50')
            ->assertSeeText('USD')
            ->assertDontSeeText('S/ 125.50');
    }
}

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
            ->call('loadTable')
            ->assertSeeText('Tipo de registro')
            ->assertSeeText('Tipo de producto')
            ->assertSeeText('Producto')
            ->assertSeeText('LENTES DE SEGURIDAD');
    }
}

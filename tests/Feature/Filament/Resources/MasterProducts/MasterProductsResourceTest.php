<?php

namespace Tests\Feature\Filament\Resources\MasterProducts;

use App\Filament\Resources\MasterProducts\Pages\ListMasterProducts;
use App\Models\MasterProduct;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MasterProductsResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_master_products_by_rubro_and_see_rubro_on_create_form(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $hardwareProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'FER-001',
            'rubro' => 'ferreteria',
            'family' => 'Herramientas',
            'description' => 'Martillo de prueba',
            'price_pen' => 10,
        ]);
        $technologyProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'TEC-001',
            'rubro' => 'tecnologia_ti',
            'family' => 'Cómputo',
            'description' => 'Teclado de prueba',
            'price_pen' => 50,
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get('/administracion/productos-maestros/crear')
            ->assertOk()
            ->assertSeeText('Rubro')
            ->assertSeeText('Ferretería');

        Livewire::test(ListMasterProducts::class)
            ->assertTableFilterExists('rubro')
            ->filterTable('rubro', 'tecnologia_ti')
            ->call('loadTable')
            ->assertCanSeeTableRecords([$technologyProduct])
            ->assertCanNotSeeTableRecords([$hardwareProduct]);
    }
}

<?php

namespace Tests\Feature\Filament\Resources\MasterProducts;

use App\Filament\Resources\MasterProducts\MasterProductResource;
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
            ->assertSee('Rubros', false)
            ->assertSeeText('Todos')
            ->assertSeeText('Tecnología TIC')
            ->filterTable('rubro', 'tecnologia_ti')
            ->call('loadTable')
            ->assertCanSeeTableRecords([$technologyProduct])
            ->assertCanNotSeeTableRecords([$hardwareProduct]);

        $technologyUrl = MasterProductResource::getUrl('index', [
            'filters' => ['rubro' => ['value' => 'tecnologia_ti']],
            'search' => 'prueba',
        ]);
        $allProductsUrl = MasterProductResource::getUrl('index', [
            'search' => 'prueba',
        ]);

        Livewire::withQueryParams([
            'filters' => ['rubro' => ['value' => 'tecnologia_ti']],
            'search' => 'prueba',
        ])
            ->test(ListMasterProducts::class)
            ->assertSet('tableFilters.rubro.value', 'tecnologia_ti')
            ->assertSet('tableSearch', 'prueba')
            ->call('loadTable')
            ->assertCanSeeTableRecords([$technologyProduct])
            ->assertCanNotSeeTableRecords([$hardwareProduct]);

        $this->get($technologyUrl)
            ->assertOk()
            ->assertSeeText('Tecnología TIC')
            ->assertSee('href="'.htmlspecialchars($technologyUrl, ENT_NOQUOTES).'"', false)
            ->assertSee('href="'.htmlspecialchars($allProductsUrl, ENT_NOQUOTES).'"', false)
            ->assertSee('aria-current="true"', false);
    }
}

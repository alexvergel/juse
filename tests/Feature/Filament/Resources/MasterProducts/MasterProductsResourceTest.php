<?php

namespace Tests\Feature\Filament\Resources\MasterProducts;

use App\Filament\Resources\MasterProducts\MasterProductResource;
use App\Filament\Resources\MasterProducts\Pages\CreateMasterProduct;
use App\Filament\Resources\MasterProducts\Pages\EditMasterProduct;
use App\Filament\Resources\MasterProducts\Pages\ListMasterProducts;
use App\Models\MasterProduct;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MasterProductsResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_master_products_by_rubro_and_see_rubro_on_create_form(): void
    {
        Storage::fake('public');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $imagePath = 'master-product-images/martillo.webp';
        Storage::disk('public')->put($imagePath, 'reference image');

        $hardwareProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'FER-001',
            'rubro' => 'ferreteria',
            'family' => 'Herramientas',
            'description' => 'Martillo de prueba',
            'image_path' => $imagePath,
            'price_pen' => 10,
            'unit_of_measure' => 'UND',
            'unit_weight' => 1.25,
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
            ->assertSeeText('Ferretería')
            ->assertSeeText('Imagen de referencia');

        Livewire::test(ListMasterProducts::class)
            ->assertTableFilterExists('rubro')
            ->assertSee('Rubros', false)
            ->assertSeeText('Todos')
            ->assertSeeText('Tecnología TIC')
            ->call('loadTable')
            ->assertCanSeeTableRecords([$hardwareProduct, $technologyProduct])
            ->assertSee('master-product-card', false)
            ->assertSee('--cols-md: repeat(2, minmax(0, 1fr))', false)
            ->assertSee('--cols-xl: repeat(5, minmax(0, 1fr))', false)
            ->assertSee('--cols-2xl: repeat(5, minmax(0, 1fr))', false)
            ->assertSeeInOrder(['FER-001', 'Martillo de prueba'])
            ->assertDontSeeText('Código FER-001')
            ->assertDontSeeText('Familia: Herramientas')
            ->assertDontSeeText('Subfamilia: Ocular')
            ->assertDontSeeText('Tipo: Lentes')
            ->assertSeeInOrder(['Unidad: UND', 'Peso 1,25', '10,00'])
            ->assertSeeText('S/ 10,00')
            ->assertSeeText('TEC-001')
            ->assertSeeText('S/ 50,00')
            ->assertSee(Storage::disk('public')->url($imagePath), false)
            ->assertSee(asset('images/product-placeholder.svg'), false)
            ->filterTable('rubro', 'tecnologia_ti')
            ->call('loadTable')
            ->assertCanSeeTableRecords([$technologyProduct])
            ->assertCanNotSeeTableRecords([$hardwareProduct]);

        Livewire::test(ListMasterProducts::class)
            ->searchTable('Herramientas')
            ->call('loadTable')
            ->assertCanSeeTableRecords([$hardwareProduct])
            ->assertCanNotSeeTableRecords([$technologyProduct]);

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

    public function test_master_product_cards_link_to_the_view_page(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'FER-VER-001',
            'description' => 'Producto visible desde la tarjeta',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListMasterProducts::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$product])
            ->assertTableActionExists('view')
            ->assertTableActionHasUrl(
                'view',
                MasterProductResource::getUrl('view', ['record' => $product]),
                $product,
            );
    }

    public function test_super_admin_can_view_product_details_and_related_spare_parts(): void
    {
        Storage::fake('public');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $imagePath = 'master-product-images/martillo-detalle.webp';
        Storage::disk('public')->put($imagePath, 'reference image');
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'FER-DET-001',
            'rubro' => 'ferreteria',
            'family' => 'Herramientas',
            'subfamily' => 'Manuales',
            'product_category' => 'Martillos',
            'price_pen' => 12.5,
            'unit_of_measure' => 'UND',
            'description' => 'Martillo de detalle',
            'image_path' => $imagePath,
            'unit_weight' => 0.75,
        ]);
        $sparePart = MasterProduct::query()->create([
            'type' => 'spare_part',
            'code' => 'REP-DET-001',
            'description' => 'Cabeza de martillo de repuesto',
        ]);
        $product->spareParts()->attach($sparePart);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');
        $catalogUrl = MasterProductResource::getUrl('index', [
            'filters' => ['rubro' => ['value' => 'ferreteria']],
            'search' => 'martillo',
        ]);

        $this->withHeader('referer', $catalogUrl)
            ->get(MasterProductResource::getUrl('view', ['record' => $product]))
            ->assertOk()
            ->assertSeeText('Datos del producto')
            ->assertSeeText('Clasificación')
            ->assertSeeText('Ferretería')
            ->assertSeeText('FER-DET-001')
            ->assertSeeText('S/ 12,50')
            ->assertSeeText('UND')
            ->assertSeeText('0,75')
            ->assertSeeText('Herramientas')
            ->assertSeeText('Manuales')
            ->assertSeeText('Martillos')
            ->assertSeeText('Repuestos asociados')
            ->assertSeeText('REP-DET-001')
            ->assertSeeText('Cabeza de martillo de repuesto')
            ->assertSee(Storage::disk('public')->url($imagePath), false)
            ->assertSee('href="'.htmlspecialchars($catalogUrl, ENT_NOQUOTES).'"', false)
            ->assertSeeText('Regresar')
            ->assertSeeText('Editar');
    }

    public function test_spare_part_detail_shows_its_related_product_and_image_fallback(): void
    {
        Storage::fake('public');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'TEC-DET-001',
            'description' => 'Taladro de detalle',
        ]);
        $sparePart = MasterProduct::query()->create([
            'type' => 'spare_part',
            'code' => 'REP-DET-002',
            'description' => 'Broca de repuesto',
        ]);
        $product->spareParts()->attach($sparePart);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get(MasterProductResource::getUrl('view', ['record' => $sparePart]))
            ->assertOk()
            ->assertSeeText('Productos asociados')
            ->assertSeeText('TEC-DET-001')
            ->assertSeeText('Taladro de detalle')
            ->assertSee(asset('images/product-placeholder.svg'), false);
    }

    public function test_product_detail_escapes_catalog_text_and_related_records(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $attack = '<script>alert(1)</script>';
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'CODE '.$attack,
            'rubro' => 'RUBRO '.$attack,
            'family' => 'FAMILY '.$attack,
            'subfamily' => 'SUBFAMILY '.$attack,
            'product_category' => 'CATEGORY '.$attack,
            'unit_of_measure' => 'UNIT '.$attack,
            'description' => 'DESCRIPTION '.$attack,
        ]);
        $sparePart = MasterProduct::query()->create([
            'type' => 'spare_part',
            'code' => 'SPARE '.$attack,
            'description' => 'RELATED '.$attack,
        ]);
        $product->spareParts()->attach($sparePart);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get(MasterProductResource::getUrl('view', ['record' => $product]))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee($attack, false);
    }

    public function test_product_detail_forbids_users_without_catalog_view_permission(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $product = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'FER-PRIV-001',
            'description' => 'Producto restringido',
        ]);
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        $this->get(MasterProductResource::getUrl('view', ['record' => $product]))
            ->assertForbidden();
    }

    public function test_super_admin_can_upload_and_see_a_master_product_reference_image(): void
    {
        Storage::fake('public');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateMasterProduct::class)
            ->fillForm([
                'type' => 'product',
                'code' => 'FER-IMAGEN-001',
                'description' => 'Martillo con imagen de referencia',
                'image_path' => UploadedFile::fake()->image('martillo.png', 120, 120),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = MasterProduct::query()->where('code', 'FER-IMAGEN-001')->firstOrFail();
        $imagePath = $product->getAttribute('image_path');

        $this->assertIsString($imagePath);
        $this->assertStringStartsWith('master-product-images/', $imagePath);
        $this->assertSame('webp', pathinfo($imagePath, PATHINFO_EXTENSION));
        $this->assertSame('martillo.webp', basename($imagePath));
        Storage::disk('public')->assertExists($imagePath);

        Livewire::test(ListMasterProducts::class)
            ->call('loadTable')
            ->assertSee(Storage::disk('public')->url($imagePath), false);

        Livewire::test(EditMasterProduct::class, ['record' => $product->getKey()])
            ->assertFormFieldExists('image_path');
    }

    public function test_super_admin_cannot_upload_a_non_image_as_a_master_product_reference(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateMasterProduct::class)
            ->fillForm([
                'type' => 'product',
                'code' => 'FER-IMAGEN-INVALIDA',
                'description' => 'Producto con archivo inválido',
                'image_path' => UploadedFile::fake()->createWithContent('archivo.png', 'esto no es una imagen'),
            ])
            ->call('create')
            ->assertHasFormErrors(['image_path']);

        $this->assertDatabaseMissing('master_products', ['code' => 'FER-IMAGEN-INVALIDA']);
    }

    public function test_super_admin_cannot_upload_a_master_product_reference_over_the_dimension_limit(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateMasterProduct::class)
            ->fillForm([
                'type' => 'product',
                'code' => 'FER-IMAGEN-GRANDE',
                'description' => 'Producto con imagen demasiado grande',
                'image_path' => UploadedFile::fake()->image('producto.png', 4097, 1),
            ])
            ->call('create')
            ->assertHasFormErrors(['image_path']);

        $this->assertDatabaseMissing('master_products', ['code' => 'FER-IMAGEN-GRANDE']);
    }
}

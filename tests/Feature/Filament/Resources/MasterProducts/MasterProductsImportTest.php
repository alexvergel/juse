<?php

namespace Tests\Feature\Filament\Resources\MasterProducts;

use App\Filament\Resources\MasterProducts\Pages\ListMasterProducts;
use App\Imports\MasterProductsImport;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\MasterProduct;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MasterProductsImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_imports_products_and_master_prices_without_assigning_a_company(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'JUSE Ferretería']);
        $existingProduct = MasterProduct::query()->create([
            'type' => 'product',
            'code' => 'EPP-OCU-LEN-0001',
            'description' => 'Descripción anterior',
            'image_path' => 'master-product-images/lentes.webp',
            'is_active' => false,
        ]);
        $existingCompanyProduct = CompanyProduct::query()->create([
            'company_id' => $company->getKey(),
            'master_product_id' => $existingProduct->getKey(),
            'price' => 2,
            'currency' => 'USD',
            'is_active' => false,
        ]);
        $filePath = $this->createSpreadsheet([
            ['EPPS', 'OCULAR', 'LENTES DE SEGURIDAD', 'EPP-OCU-LEN-0001', 'UNID', 'LENTES TEC-LITE HC', '1, 245.00', 0.1],
            ['EPPS', 'OCULAR', 'GAFAS', 'EPP-OCU-LEN-0002', 'UNID', 'LENTES TEC-LITE AF', '4.378,82', 0.2, 'Tecnología TI'],
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListMasterProducts::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('catalogo.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $existingProduct->refresh();
        $existingCompanyProduct->refresh();
        $newProduct = MasterProduct::query()->where('code', 'EPP-OCU-LEN-0002')->firstOrFail();

        $this->assertSame('EPPS', $existingProduct->family);
        $this->assertSame('ferreteria', $existingProduct->rubro);
        $this->assertSame('OCULAR', $existingProduct->subfamily);
        $this->assertSame('LENTES DE SEGURIDAD', $existingProduct->product_category);
        $this->assertSame('LENTES TEC-LITE HC', $existingProduct->description);
        $this->assertSame('master-product-images/lentes.webp', $existingProduct->image_path);
        $this->assertSame('1245.0000', $existingProduct->price_pen);
        $this->assertSame('0.1000', $existingProduct->unit_weight);
        $this->assertFalse($existingProduct->is_active);
        $this->assertSame('2.0000', $existingCompanyProduct->price);
        $this->assertSame('USD', $existingCompanyProduct->currency);
        $this->assertFalse($existingCompanyProduct->is_active);
        $this->assertSame('LENTES TEC-LITE AF', $newProduct->description);
        $this->assertSame('tecnologia_ti', $newProduct->rubro);
        $this->assertSame('4378.8200', $newProduct->price_pen);
        $this->assertDatabaseMissing('company_products', [
            'company_id' => $company->getKey(),
            'master_product_id' => $newProduct->getKey(),
        ]);
    }

    public function test_invalid_excel_values_abort_the_import(): void
    {
        $rows = [];

        for ($index = 1; $index <= 500; $index++) {
            $rows[] = [
                'EPPS',
                'OCULAR',
                'LENTES DE SEGURIDAD',
                sprintf('EPP-OCU-LEN-%04d', $index),
                'UNID',
                'Producto válido '.$index,
                4.5,
                0.1,
            ];
        }

        $rows[] = ['EPPS', 'OCULAR', 'GAFAS', 'CODIGO-INVALIDO', 'UNID', 'Producto inválido', 'sin precio', 0.2];
        $filePath = $this->createSpreadsheet($rows);

        try {
            try {
                DB::transaction(fn (): mixed => Excel::import(new MasterProductsImport, $filePath));
                $this->fail('Se esperaba que el Excel inválido fuera rechazado.');
            } catch (ValidationException $exception) {
                $this->assertSame(
                    ['No se importó el Excel. Registro 501 (código CODIGO-INVALIDO): El precio en soles debe ser numérico.'],
                    $exception->errors()['file'],
                );
            }
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->assertDatabaseCount('master_products', 0);
        $this->assertDatabaseCount('company_products', 0);
    }

    public function test_catalog_viewer_cannot_see_the_import_action(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $role = Role::query()->create([
            'name' => 'catalog_viewer',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(Permission::findByName('catalog.view', 'web'));
        $user->assignRole($role);

        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListMasterProducts::class)
            ->assertActionHidden('importExcel');
    }

    public function test_unknown_rubro_rejects_the_import_without_creating_products(): void
    {
        $filePath = $this->createSpreadsheet([
            ['OTRAS', 'GENERAL', 'INSUMO', 'RUBRO-INVALIDO', 'UNID', 'Producto de rubro desconocido', 10, 0.1, 'Industria desconocida'],
        ]);

        try {
            try {
                DB::transaction(fn (): mixed => Excel::import(new MasterProductsImport, $filePath));
                $this->fail('Se esperaba que el Excel con rubro desconocido fuera rechazado.');
            } catch (ValidationException $exception) {
                $this->assertSame(
                    ['No se importó el Excel. Registro 1 (código RUBRO-INVALIDO): El rubro no es válido. Usa uno de los rubros disponibles.'],
                    $exception->errors()['file'],
                );
            }
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->assertDatabaseCount('master_products', 0);
        $this->assertDatabaseCount('company_products', 0);
    }

    public function test_import_processes_all_six_thousand_products_across_chunks(): void
    {
        $rows = [];

        for ($index = 1; $index <= 6000; $index++) {
            $rows[] = [
                'FERRETERIA',
                'SUBFAMILIA '.intdiv($index, 100),
                'HERRAMIENTA',
                sprintf('JUSE-%05d', $index),
                'UNID',
                'Producto '.$index,
                $index / 100,
                0.1,
            ];
        }

        $filePath = $this->createSpreadsheet($rows);
        $import = new MasterProductsImport;

        try {
            DB::transaction(fn (): mixed => Excel::import($import, $filePath));
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $lastProduct = MasterProduct::query()->where('code', 'JUSE-06000')->firstOrFail();

        $this->assertSame(6000, $import->getProcessedRecords());
        $this->assertSame(6000, $import->getCreatedRecords());
        $this->assertSame(0, $import->getUpdatedRecords());
        $this->assertDatabaseCount('master_products', 6000);
        $this->assertDatabaseCount('company_products', 0);
        $this->assertSame('HERRAMIENTA', $lastProduct->product_category);
        $this->assertSame('ferreteria', $lastProduct->rubro);
        $this->assertSame('60.0000', $lastProduct->price_pen);
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function createSpreadsheet(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->fromArray([
            ['FAMILIA', 'SUBFAMILIA', 'TIPO', 'CODIGO', 'UNIDAD', 'DESCRIPCION', 'PRECIO', 'PESO', 'RUBRO'],
            ...$rows,
        ]);

        $filePath = tempnam(sys_get_temp_dir(), 'juse-products-');

        if ($filePath === false) {
            throw new \RuntimeException('No se pudo crear un archivo temporal para la prueba.');
        }

        (new Xlsx($spreadsheet))->save($filePath);
        $spreadsheet->disconnectWorksheets();

        return $filePath;
    }
}

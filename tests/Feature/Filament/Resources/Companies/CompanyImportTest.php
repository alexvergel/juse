<?php

namespace Tests\Feature\Filament\Resources\Companies;

use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CompanyImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_imports_and_updates_companies_without_overwriting_quotation_settings(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $existingCompany = Company::query()->create([
            'company_code' => 'MNI',
            'legal_name' => 'Nombre anterior',
            'tax_id' => '20613268520',
            'fiscal_address' => 'Domicilio fiscal guardado',
            'logo_path' => 'company-logos/malque.webp',
            'primary_color' => '#123456',
        ]);
        $filePath = $this->createSpreadsheet([
            [0, 'EICB', 'BAJA DE OFICIO', 'EMPRESAS DE INVERSIONES CELIS BURGA E.I.R.L', '20613022652', 'CAL.SAN MARTIN MZA. 23 LOTE. 2 SEC. 2 EL MILAGRO', '959339890', 'e.inversionescelisburga@gmail.com', 'ESPINOLA BOCANEGRA JILMER ALEJANDRO'],
            [1, 'MNI', 'ACTIVO', 'MALQUE NEGOCIOS E INDUSTRIAS E.I.R.L.', '20613268520', 'MZA. 71 LOTE. 01 A.H. VICTOR RAUL HAYA DE LA TORRE', '924320695', 'malqueneg@gmail.com', 'PEREDA MONTOYA SANDRA MIREYA'],
            [2, 'LEGACY-ID', 'ACTIVO', 'SERVICIOS Y NEGOCIOS DEL NORTE S.A.C.', '20614179211', 'PANAMERICANA NORTE KM. 573', '924133818', 'herradelnorte@gmail.com', 'HERRERA MEREGILDO KATHERINE ROXANA'],
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListCompanies::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('01_BD_EMPRESAS.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $existingCompany->refresh();
        $inactiveCompany = Company::query()->where('company_code', 'EICB')->firstOrFail();
        $newCompany = Company::query()->where('company_code', 'SNN')->firstOrFail();

        $this->assertSame(3, Company::query()->count());
        $this->assertSame('MALQUE NEGOCIOS E INDUSTRIAS E.I.R.L.', $existingCompany->getAttribute('legal_name'));
        $this->assertSame('MZA. 71 LOTE. 01 A.H. VICTOR RAUL HAYA DE LA TORRE', $existingCompany->getAttribute('local_address'));
        $this->assertSame('PEREDA MONTOYA SANDRA MIREYA', $existingCompany->getAttribute('sales_contact'));
        $this->assertSame('Domicilio fiscal guardado', $existingCompany->getAttribute('fiscal_address'));
        $this->assertSame('company-logos/malque.webp', $existingCompany->getAttribute('logo_path'));
        $this->assertSame('#123456', $existingCompany->getAttribute('primary_color'));

        $this->assertFalse($inactiveCompany->getAttribute('is_active'));
        $this->assertSame('20613022652', $inactiveCompany->getAttribute('tax_id'));
        $this->assertTrue($newCompany->getAttribute('is_active'));
        $this->assertSame('924133818', $newCompany->getAttribute('phone'));
        $this->assertSame('herradelnorte@gmail.com', $newCompany->getAttribute('email'));
    }

    public function test_invalid_company_data_rejects_the_entire_excel_import(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $filePath = $this->createSpreadsheet([
            [0, 'EICB', 'ACTIVO', 'Empresa válida', '20613022652', 'Dirección', '959339890', 'empresa@example.com', 'Encargado'],
            [1, 'MNI', 'ACTIVO', 'Empresa con RUC inválido', '123', 'Dirección', '924320695', 'malquen@example.com', 'Encargado'],
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListCompanies::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('empresas-invalidas.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->assertDatabaseCount('companies', 0);
    }

    public function test_non_admin_user_cannot_see_the_company_import_action(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('catalog_manager');

        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanies::class)
            ->assertActionHidden('importExcel');
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function createSpreadsheet(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([
            ['index', 'ID_EMPRESA', 'ESTADO', 'RAZÓN SOCIAL', 'RUC', 'LOCAL ALQUILADO', 'CELULAR', 'CORREO', 'ENCARGADO DE VENTAS'],
            ...$rows,
        ]);

        $filePath = tempnam(sys_get_temp_dir(), 'juse-companies-');

        if ($filePath === false) {
            throw new \RuntimeException('No se pudo crear un archivo temporal para la prueba.');
        }

        (new Xlsx($spreadsheet))->save($filePath);
        $spreadsheet->disconnectWorksheets();

        return $filePath;
    }
}

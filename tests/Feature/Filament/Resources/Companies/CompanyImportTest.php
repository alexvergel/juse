<?php

namespace Tests\Feature\Filament\Resources\Companies;

use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use DateTimeImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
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

    public function test_import_selects_the_company_sheet_and_preserves_fields_missing_from_the_file(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $existingCompany = Company::query()->create([
            'legal_name' => 'Nombre anterior',
            'tax_id' => '20613268520',
            'local_address' => 'Dirección que debe conservarse',
            'phone' => '900111222',
            'email' => 'conservado@example.com',
            'sales_contact' => 'Encargado existente',
            'is_active' => false,
        ]);
        $filePath = $this->createMultiSheetSpreadsheet([
            'Resumen' => [
                'headings' => ['RAZÓN SOCIAL', 'RUC'],
                'rows' => [['Empresa de otra hoja', '20111111111']],
            ],
            'EMPRESA' => [
                'headings' => ['NOMBRE O RAZÓN SOCIAL', 'RUC'],
                'rows' => [['Nombre actualizado', '20613268520']],
            ],
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListCompanies::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('empresas-con-varias-hojas.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $existingCompany->refresh();

        $this->assertSame(1, Company::query()->count());
        $this->assertSame('NOMBRE ACTUALIZADO', $existingCompany->legal_name);
        $this->assertSame('Dirección que debe conservarse', $existingCompany->local_address);
        $this->assertSame('900111222', $existingCompany->phone);
        $this->assertSame('conservado@example.com', $existingCompany->email);
        $this->assertSame('Encargado existente', $existingCompany->sales_contact);
        $this->assertFalse($existingCompany->is_active);
    }

    public function test_import_rejects_a_workbook_without_a_company_sheet(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $filePath = $this->createMultiSheetSpreadsheet([
            'Resumen' => [
                'headings' => ['RAZÓN SOCIAL', 'RUC'],
                'rows' => [['Empresa no seleccionable', '20111111111']],
            ],
            'CLIENTES' => [
                'headings' => ['RAZÓN SOCIAL', 'RUC'],
                'rows' => [['Cliente no seleccionable', '20122222222']],
            ],
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListCompanies::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('libro-sin-hoja-empresa.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertNotified('No se pudo importar el archivo');
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->assertDatabaseCount('companies', 0);
    }

    public function test_import_rejects_a_workbook_with_multiple_company_sheets(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $filePath = $this->createMultiSheetSpreadsheet([
            'Empresa' => [
                'headings' => ['RAZÓN SOCIAL', 'RUC'],
                'rows' => [['Empresa de primera hoja', '20111111111']],
            ],
            'EMPRESAS' => [
                'headings' => ['RAZÓN SOCIAL', 'RUC'],
                'rows' => [['Empresa de segunda hoja', '20122222222']],
            ],
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListCompanies::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('empresas-con-hojas-ambiguas.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertNotified('No se pudo importar el archivo');
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->assertDatabaseCount('companies', 0);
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

    public function test_import_maps_registration_fields_by_heading_and_preserves_blank_optional_values(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $existingCompany = Company::query()->create([
            'company_code' => 'MNI',
            'legal_name' => 'NOMBRE ANTERIOR',
            'tax_id' => '20613268520',
            'general_manager' => 'GERENTE EXISTENTE',
            'activity_number' => '4663',
            'activity_detail' => 'DETALLE EXISTENTE',
            'observation' => 'OBSERVACIÓN EXISTENTE',
        ]);
        $additionalHeadings = [
            'DOMICILIO FISCAL',
            'TIPO SOCIETARIO',
            'GERENTE GENERAL',
            'CARGO DEL GERENTE GENERAL',
            'NÚMERO DE TRABAJADORES',
            'DNI DEL ENCARGADO DE VENTAS',
            'FECHA DE INGRESO DEL ENCARGADO DE VENTAS',
            'ENCARGADO DEL ALMACÉN',
            'DNI DEL ENCARGADO DEL ALMACÉN',
            'FECHA DE INGRESO DEL ENCARGADO DEL ALMACÉN',
            'JEFE DE ALMACÉN',
            'DNI DEL JEFE DE ALMACÉN',
            'FECHA DE INGRESO DEL JEFE DE ALMACÉN',
            'FECHA DE INICIO DE FACTURACIÓN',
            'ACTIVIDAD',
            'OBSERVACIÓN',
        ];
        $emptyOptionalValues = array_fill(0, count($additionalHeadings), null);
        $filePath = $this->createSpreadsheet([
            [
                0,
                'ID_IGNORADO',
                'ACTIVO',
                'EMPRESA IMPORTADA',
                '20614179211',
                'DIRECCIÓN DEL LOCAL',
                '959339890',
                'importada@example.com',
                'ENCARGADO DE VENTAS',
                'DOMICILIO FISCAL',
                'S.A.C.',
                'GERENTE GENERAL',
                'GERENCIA GENERAL',
                28,
                '12345678',
                ExcelDate::dateTimeToExcel(new DateTimeImmutable('2024-01-15')),
                'ENCARGADO DE ALMACÉN',
                '23456789',
                '16/02/2024',
                'JEFE DE ALMACÉN',
                '34567890',
                '2024-03-17',
                '2024-04-18',
                '4663, 4659',
                'OBSERVACIÓN IMPORTADA',
            ],
            [
                1,
                'ID_IGNORADO',
                'ACTIVO',
                'NOMBRE ACTUALIZADO',
                '20613268520',
                'DIRECCIÓN ACTUALIZADA',
                '924320695',
                'actualizada@example.com',
                'VENTAS ACTUALIZADO',
                ...$emptyOptionalValues,
            ],
        ], $additionalHeadings);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListCompanies::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('empresas-completas.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $importedCompany = Company::query()->where('tax_id', '20614179211')->firstOrFail();
        $existingCompany->refresh();

        $this->assertSame('EMPRESA IMPORTADA S.A.C.', $importedCompany->legal_name);
        $this->assertSame('DOMICILIO FISCAL', $importedCompany->fiscal_address);
        $this->assertSame('GERENTE GENERAL', $importedCompany->general_manager);
        $this->assertSame('GERENCIA GENERAL', $importedCompany->general_manager_title);
        $this->assertSame(28, $importedCompany->employee_count);
        $this->assertSame('12345678', $importedCompany->sales_contact_dni);
        $this->assertSame('2024-01-15', $importedCompany->sales_contact_hired_at->format('Y-m-d'));
        $this->assertSame('ENCARGADO DE ALMACÉN', $importedCompany->warehouse_contact);
        $this->assertSame('23456789', $importedCompany->warehouse_contact_dni);
        $this->assertSame('2024-02-16', $importedCompany->warehouse_contact_hired_at->format('Y-m-d'));
        $this->assertSame('JEFE DE ALMACÉN', $importedCompany->warehouse_manager);
        $this->assertSame('34567890', $importedCompany->warehouse_manager_dni);
        $this->assertSame('2024-03-17', $importedCompany->warehouse_manager_hired_at->format('Y-m-d'));
        $this->assertSame('2024-04-18', $importedCompany->invoice_start_date->format('Y-m-d'));
        $this->assertSame('4663', $importedCompany->primary_activity_number);
        $this->assertSame('4659', $importedCompany->activity_number);
        $this->assertSame(
            "4663 — VENTA AL POR MAYOR DE MATERIALES DE CONSTRUCCIÓN, ARTÍCULOS DE FERRETERÍA Y EQUIPO Y MATERIALES DE FONTANERÍA Y CALEFACCIÓN (PRINCIPAL)\n".
            '4659 — VENTA AL POR MAYOR DE OTROS TIPOS DE MAQUINARIA Y EQUIPO (SECUNDARIA)',
            $importedCompany->activity_detail,
        );
        $this->assertSame('OBSERVACIÓN IMPORTADA', $importedCompany->observation);
        $this->assertSame('GERENTE EXISTENTE', $existingCompany->general_manager);
        $this->assertSame('4663', $existingCompany->activity_number);
        $this->assertSame('DETALLE EXISTENTE', $existingCompany->activity_detail);
        $this->assertSame('OBSERVACIÓN EXISTENTE', $existingCompany->observation);
    }

    public function test_invalid_optional_registration_data_rejects_the_entire_import(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $filePath = $this->createSpreadsheet([
            [0, 'ID_IGNORADO', 'ACTIVO', 'EMPRESA CON DNI INVÁLIDO', '20614179211', 'Dirección', '959339890', 'empresa@example.com', 'Encargado', '1234567'],
        ], ['DNI DEL ENCARGADO DE VENTAS']);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListCompanies::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('empresas-dni-invalido.xlsx', file_get_contents($filePath))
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

    public function test_unknown_activity_code_rejects_the_entire_import(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $filePath = $this->createSpreadsheet([
            [0, 'ID_IGNORADO', 'ACTIVO', 'EMPRESA CON ACTIVIDAD INVÁLIDA', '20614179211', 'Dirección', '959339890', 'empresa@example.com', 'Encargado', '9999'],
        ], ['ACTIVIDAD']);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListCompanies::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('empresas-actividad-invalida.xlsx', file_get_contents($filePath))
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
    private function createSpreadsheet(array $rows, array $additionalHeadings = []): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([
            [
                'index',
                'ID_EMPRESA',
                'ESTADO',
                'RAZÓN SOCIAL',
                'RUC',
                'LOCAL ALQUILADO',
                'CELULAR',
                'CORREO',
                'ENCARGADO DE VENTAS',
                ...$additionalHeadings,
            ],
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

    /**
     * @param  array<string, array{headings: list<string>, rows: list<list<mixed>>}>  $worksheets
     */
    private function createMultiSheetSpreadsheet(array $worksheets): string
    {
        $spreadsheet = new Spreadsheet;

        foreach ($worksheets as $name => $worksheetData) {
            $worksheet = $name === array_key_first($worksheets)
                ? $spreadsheet->getActiveSheet()
                : $spreadsheet->createSheet();
            $worksheet->setTitle($name);
            $worksheet->fromArray([
                $worksheetData['headings'],
                ...$worksheetData['rows'],
            ]);
        }

        $filePath = tempnam(sys_get_temp_dir(), 'juse-companies-');

        if ($filePath === false) {
            throw new \RuntimeException('No se pudo crear un archivo temporal para la prueba.');
        }

        (new Xlsx($spreadsheet))->save($filePath);
        $spreadsheet->disconnectWorksheets();

        return $filePath;
    }
}

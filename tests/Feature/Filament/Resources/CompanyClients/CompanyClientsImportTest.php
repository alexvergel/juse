<?php

namespace Tests\Feature\Filament\Resources\CompanyClients;

use App\Filament\Resources\MasterClients\Pages\ListMasterClients;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyMembership;
use App\Models\MasterClient;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CompanyClientsImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_imports_master_clients_without_assigning_them_to_a_company(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa de importación']);
        $existingMasterClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Nombre anterior',
            'tax_id' => '20123456789',
            'fiscal_address' => 'Domicilio anterior',
            'email' => 'anterior@example.test',
            'phone' => '999000111',
        ]);
        $existingCompanyClient = CompanyClient::query()->create([
            'company_id' => $company->getKey(),
            'master_client_id' => $existingMasterClient->getKey(),
            'delivery_address' => 'Lugar de entrega conservado',
            'productive_site_address' => 'Sede anterior',
        ]);
        $filePath = $this->createSpreadsheet([
            $this->clientRow([
                'id' => 999,
                'status' => 'EN REVISIÓN',
                'legal_name' => 'Cliente actualizado S.A.C.',
                'tax_id' => '20123456789',
                'fiscal_address' => 'Domicilio fiscal actualizado',
                'productive_site_address' => 'Sede productiva actualizada',
                'deposit_address' => 'Depósito actualizado',
                'invoice_documents' => 'Recepción actualizada',
                'grr' => 'Referencia actualizada',
                'phone' => '999123456',
                'email' => 'Contacto@Ejemplo.test',
                'requester_area' => 'Área actualizada',
                'contact_person' => 'Encargado actualizado',
            ]),
            $this->clientRow([
                'id' => 1000,
                'status' => 'DE BAJA',
                'legal_name' => 'Cliente nuevo S.A.C.',
                'tax_id' => '20987654321',
                'fiscal_address' => 'Domicilio fiscal nuevo',
                'productive_site_address' => 'Sede productiva nueva',
            ]),
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListMasterClients::class)
                ->mountAction('importExcel')
                ->assertFormFieldDoesNotExist('company_id')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('02_BD_CLIENTES.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $existingMasterClient->refresh();
        $existingCompanyClient->refresh();
        $newMasterClient = MasterClient::query()
            ->where('tax_id', '20987654321')
            ->firstOrFail();

        $this->assertSame(2, MasterClient::query()->count());
        $this->assertSame(1, CompanyClient::query()->count());
        $this->assertSame('CLI-0001', $existingMasterClient->client_code);
        $this->assertSame('CLIENTE ACTUALIZADO S.A.C.', $existingMasterClient->legal_name);
        $this->assertSame('DOMICILIO FISCAL ACTUALIZADO', $existingMasterClient->fiscal_address);
        $this->assertSame('Contacto@Ejemplo.test', $existingMasterClient->email);
        $this->assertSame(CompanyClient::STATUS_ACTIVE, $existingCompanyClient->status);
        $this->assertSame('Sede anterior', $existingCompanyClient->productive_site_address);
        $this->assertSame('Lugar de entrega conservado', $existingCompanyClient->delivery_address);
        $this->assertSame('CLI-0002', $newMasterClient->client_code);
        $this->assertSame('DOMICILIO FISCAL NUEVO', $newMasterClient->fiscal_address);

        Livewire::test(ListMasterClients::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$newMasterClient]);
    }

    public function test_import_accepts_the_provided_headers_and_numeric_ruc_format(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        Company::query()->create(['legal_name' => 'Empresa de importación']);
        $filePath = $this->createSpreadsheet([
            [
                'CLI-0001',
                'ACTIVO',
                'Cliente del formato original',
                20987654321.0,
                'Domicilio de prueba',
                'Sede de prueba',
                'Depósito de prueba',
                'Documentos de prueba',
                'Referencia de prueba',
                '999123456',
                'cliente@example.test',
                'Área solicitante',
                'Persona encargada',
            ],
        ], [
            'ID_CLIENTE',
            'ESTADO_EMPRESA',
            'RAZÓN SOCIAL ',
            'RUC',
            "DOMICILIO FISCAL \n",
            'PR. S.PRODUCTIVA',
            'DE. DEPOSITO ',
            'FACTURA Y DOCUMENTOS',
            'GRR',
            'CELULAR ',
            'CORREO ',
            'SOLICITANTE/ AREA',
            'ENCARGADO ',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListMasterClients::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('02_BD_CLIENTES.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->assertDatabaseHas('master_clients', [
            'tax_id' => '20987654321',
            'legal_name' => 'CLIENTE DEL FORMATO ORIGINAL',
            'fiscal_address' => 'DOMICILIO DE PRUEBA',
        ]);
        $this->assertDatabaseCount('company_clients', 0);
    }

    public function test_import_selects_the_client_sheet_and_imports_only_available_form_fields(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        Company::query()->create(['legal_name' => 'Empresa habilitada']);
        $existingClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'CLIENTE EXISTENTE',
            'tax_id' => '20123456789',
            'fiscal_address' => 'Domicilio conservado',
            'email' => 'conservado@example.test',
            'phone' => '999000111',
            'status' => MasterClient::STATUS_INACTIVE,
            'requester_area' => 'ÁREA ANTERIOR',
        ]);
        $filePath = $this->createMultiSheetSpreadsheet([
            'Resumen' => [
                'headings' => ['RUC', 'RAZÓN SOCIAL'],
                'rows' => [['20911111111', 'Cliente de otra hoja']],
            ],
            'CLIENTES' => [
                'headings' => ['RUC', 'RAZÓN SOCIAL', 'SOLICITANTE / ÁREA'],
                'rows' => [
                    ['20123456789', null, 'Área actualizada'],
                    ['20987654321', 'Cliente nuevo', 'Área nueva'],
                ],
            ],
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListMasterClients::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('clientes-con-varias-hojas.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $existingClient->refresh();
        $newClient = MasterClient::query()->where('tax_id', '20987654321')->firstOrFail();

        $this->assertSame(2, MasterClient::query()->count());
        $this->assertSame('CLIENTE EXISTENTE', $existingClient->legal_name);
        $this->assertSame('Domicilio conservado', $existingClient->fiscal_address);
        $this->assertSame('conservado@example.test', $existingClient->email);
        $this->assertSame(MasterClient::STATUS_INACTIVE, $existingClient->status);
        $this->assertSame('ÁREA ACTUALIZADA', $existingClient->requester_area);
        $this->assertSame('CLIENTE NUEVO', $newClient->legal_name);
        $this->assertSame(MasterClient::STATUS_ACTIVE, $newClient->status);
        $this->assertSame('ÁREA NUEVA', $newClient->requester_area);
        $this->assertNull($newClient->email);
        $this->assertDatabaseCount('company_clients', 0);
    }

    public function test_invalid_row_in_a_later_chunk_rolls_back_the_entire_client_import(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        Company::query()->create(['legal_name' => 'Empresa de importación inválida']);
        $rows = [];

        for ($index = 1; $index <= 500; $index++) {
            $rows[] = $this->clientRow([
                'id' => $index,
                'legal_name' => 'Cliente de prueba '.$index,
                'tax_id' => sprintf('209%08d', $index),
            ]);
        }

        $rows[] = $this->clientRow([
            'id' => 501,
            'legal_name' => 'Cliente con RUC inválido',
            'tax_id' => '123',
        ]);
        $filePath = $this->createSpreadsheet($rows);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListMasterClients::class)
                ->mountAction('importExcel')
                ->assertFormFieldDoesNotExist('company_id')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('clientes-invalidos.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->assertDatabaseCount('master_clients', 0);
        $this->assertDatabaseCount('company_clients', 0);
    }

    public function test_user_without_client_management_cannot_see_the_import_action(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $company = Company::query()->create(['legal_name' => 'Empresa de solo lectura']);
        $role = Role::query()->where('name', 'ventas')->firstOrFail();
        $role->update(['panel_ids' => ['administracion']]);
        CompanyMembership::query()->create([
            'company_id' => $company->getKey(),
            'user_id' => $user->getKey(),
            'role_id' => $role->getKey(),
        ]);

        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListMasterClients::class)
            ->assertActionHidden('importExcel');
    }

    public function test_company_manager_can_import_clients_without_assigning_them_to_a_company(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $role = Role::query()->where('name', 'admin_empresa')->firstOrFail();
        $manageableCompany = Company::query()->create(['legal_name' => 'Empresa administrada']);
        CompanyMembership::query()->create([
            'company_id' => $manageableCompany->getKey(),
            'user_id' => $user->getKey(),
            'role_id' => $role->getKey(),
        ]);
        $otherUser = User::factory()->create();
        $assignedMasterClient = MasterClient::query()->create([
            'created_by' => $otherUser->getKey(),
            'legal_name' => 'Cliente asignado',
            'tax_id' => '20111111111',
        ]);
        $companyClient = CompanyClient::query()->create([
            'company_id' => $manageableCompany->getKey(),
            'master_client_id' => $assignedMasterClient->getKey(),
            'productive_site_address' => 'Sede que debe conservarse',
        ]);
        $filePath = $this->createSpreadsheet([
            $this->clientRow([
                'legal_name' => 'Cliente registrado desde Excel',
                'tax_id' => '20987654321',
            ]),
            $this->clientRow([
                'legal_name' => 'Cliente asignado actualizado',
                'tax_id' => '20111111111',
                'status' => 'DE BAJA',
                'productive_site_address' => 'Sede ignorada durante la importación',
            ]),
        ]);

        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListMasterClients::class)
                ->mountAction('importExcel')
                ->assertFormFieldDoesNotExist('company_id')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('clientes-sin-asignar.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->assertDatabaseHas('master_clients', [
            'created_by' => $user->getKey(),
            'tax_id' => '20987654321',
        ]);
        $this->assertDatabaseHas('master_clients', [
            'id' => $assignedMasterClient->getKey(),
            'legal_name' => 'CLIENTE ASIGNADO ACTUALIZADO',
        ]);
        $this->assertDatabaseHas('company_clients', [
            'id' => $companyClient->getKey(),
            'status' => CompanyClient::STATUS_ACTIVE,
            'productive_site_address' => 'Sede que debe conservarse',
        ]);
        $this->assertDatabaseCount('company_clients', 1);
    }

    public function test_company_manager_cannot_update_another_users_master_client_from_an_import(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $masterClient = MasterClient::query()->create([
            'created_by' => $otherUser->getKey(),
            'legal_name' => 'Cliente protegido',
            'tax_id' => '20987654321',
        ]);
        $role = Role::query()->where('name', 'admin_empresa')->firstOrFail();
        $company = Company::query()->create(['legal_name' => 'Empresa administrada']);
        CompanyMembership::query()->create([
            'company_id' => $company->getKey(),
            'user_id' => $user->getKey(),
            'role_id' => $role->getKey(),
        ]);
        $filePath = $this->createSpreadsheet([
            $this->clientRow([
                'legal_name' => 'Nombre que no debe guardarse',
                'tax_id' => '20987654321',
            ]),
        ]);

        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListMasterClients::class)
                ->mountAction('importExcel')
                ->assertFormFieldDoesNotExist('company_id')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('cliente-protegido.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertNotified('No se pudo importar el archivo');
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $this->assertDatabaseHas('master_clients', [
            'id' => $masterClient->getKey(),
            'legal_name' => 'Cliente protegido',
            'tax_id' => '20987654321',
        ]);
        $this->assertDatabaseCount('company_clients', 0);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return list<mixed>
     */
    private function clientRow(array $overrides = []): array
    {
        $record = array_merge([
            'id' => 1,
            'status' => 'ACTIVO',
            'legal_name' => 'Cliente de prueba',
            'tax_id' => '20123456789',
            'fiscal_address' => 'Domicilio fiscal de prueba',
            'productive_site_address' => 'Sede productiva de prueba',
            'deposit_address' => 'Depósito de prueba',
            'invoice_documents' => 'Factura y documentos de prueba',
            'grr' => 'GRR de prueba',
            'phone' => '999111222',
            'email' => 'cliente@example.test',
            'requester_area' => 'Área de prueba',
            'contact_person' => 'Encargado de prueba',
        ], $overrides);

        return [
            $record['id'],
            $record['status'],
            $record['legal_name'],
            $record['tax_id'],
            $record['fiscal_address'],
            $record['productive_site_address'],
            $record['deposit_address'],
            $record['invoice_documents'],
            $record['grr'],
            $record['phone'],
            $record['email'],
            $record['requester_area'],
            $record['contact_person'],
        ];
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function createSpreadsheet(array $rows, ?array $headings = null): string
    {
        $headings ??= [
            'ID_CLIENTE',
            'ESTADO_EMPRESA',
            'RAZÓN SOCIAL',
            'RUC',
            'DOMICILIO FISCAL',
            'PR. S.PRODUCTIVA',
            'DE. DEPOSITO',
            'FACTURA Y DOCUMENTOS',
            'GRR',
            'CELULAR',
            'CORREO',
            'SOLICITANTE/AREA',
            'ENCARGADO',
        ];
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([
            $headings,
            ...$rows,
        ]);

        $filePath = tempnam(sys_get_temp_dir(), 'juse-clients-');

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

        $filePath = tempnam(sys_get_temp_dir(), 'juse-clients-');

        if ($filePath === false) {
            throw new \RuntimeException('No se pudo crear un archivo temporal para la prueba.');
        }

        (new Xlsx($spreadsheet))->save($filePath);
        $spreadsheet->disconnectWorksheets();

        return $filePath;
    }
}

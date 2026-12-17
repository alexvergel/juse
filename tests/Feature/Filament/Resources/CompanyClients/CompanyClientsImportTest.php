<?php

namespace Tests\Feature\Filament\Resources\CompanyClients;

use App\Filament\Resources\MasterClients\Pages\ListMasterClients;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\MasterClient;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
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

    public function test_import_detects_header_row_three_and_maps_original_client_headings(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        Company::query()->create(['legal_name' => 'Empresa de importación']);
        $headings = [
            'ITM',
            'N° DE TRABAJADORES',
            'ACTIVIDAD PRIMARIA',
            'ACTIVIDAD SECUNDARIA',
            'REINFO',
            'PADRONES:',
            'RAZÓN SOCIAL',
            'RUC',
            'DOMICILIO FISCAL',
            'PR. S.PRODUCTIVA',
            'DE. DEPOSITO',
            'FACTURA Y DOCUMNTS',
            'GRR',
            'TRNASPORTE SERA ASUMIDO POR:',
            'CELULAR',
            'CORREO',
            'CONTRASEÑA DE CORREO',
            'SOLICITANTE/ AREA',
            'ENCARGADO',
            'DNI ENCARGADO',
            'GERENTE',
            'OBSERVACIÓN',
            'FECHA',
        ];
        $filePath = $this->createSpreadsheet([
            [
                'CLI-TEST',
                14,
                'Comercio',
                'Servicios',
                'REINFO 42',
                'Vigente en padrones',
                'Cliente importado desde fila tres',
                '20987654321',
                'Domicilio fiscal de prueba',
                'Sede productiva de prueba',
                'Depósito de prueba',
                'Factura y documentos de prueba',
                'GRR de prueba',
                'Proveedor de transporte',
                '999123456',
                'cliente-original@example.test',
                'ClaveCaseSensitive123',
                'Logística',
                'Persona encargada',
                '12345678',
                'Gerente de prueba',
                'Observación de prueba',
                '2025-02-11',
            ],
        ], $headings, [
            ['Base de datos de clientes'],
            [null],
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListMasterClients::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('clientes-encabezados-originales.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $client = MasterClient::query()->where('tax_id', '20987654321')->firstOrFail();

        $this->assertSame('CLIENTE IMPORTADO DESDE FILA TRES', $client->legal_name);
        $this->assertSame(MasterClient::STATUS_ACTIVE, $client->status);
        $this->assertSame(14, $client->employee_count);
        $this->assertSame('COMERCIO', $client->primary_activity);
        $this->assertSame('SERVICIOS', $client->secondary_activity);
        $this->assertSame('REINFO 42', $client->reinfo);
        $this->assertSame('VIGENTE EN PADRONES', $client->tax_registry_status);
        $this->assertSame('DOMICILIO FISCAL DE PRUEBA', $client->fiscal_address);
        $this->assertSame('SEDE PRODUCTIVA DE PRUEBA', $client->productive_site_address);
        $this->assertSame('DEPÓSITO DE PRUEBA', $client->deposit_address);
        $this->assertSame('FACTURA Y DOCUMENTOS DE PRUEBA', $client->invoice_documents);
        $this->assertSame('GRR DE PRUEBA', $client->grr);
        $this->assertSame('PROVEEDOR DE TRANSPORTE', $client->transport_assumed_by);
        $this->assertSame('999123456', $client->phone);
        $this->assertSame('cliente-original@example.test', $client->email);
        $this->assertSame('ClaveCaseSensitive123', $client->email_password);
        $this->assertSame('LOGÍSTICA', $client->requester_area);
        $this->assertSame('PERSONA ENCARGADA', $client->contact_person);
        $this->assertSame('12345678', $client->contact_person_dni);
        $this->assertSame('GERENTE DE PRUEBA', $client->manager);
        $this->assertSame('OBSERVACIÓN DE PRUEBA', $client->notes);
        $this->assertSame('2025-02-11', $client->record_date->format('Y-m-d'));
    }

    public function test_import_skips_invalid_optional_values_and_reports_omitted_rows(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        Company::query()->create(['legal_name' => 'Empresa de importación']);
        $filePath = $this->createSpreadsheet([
            [
                'Cliente con datos opcionales inválidos',
                '123',
                'correo inválido',
                'muchos',
                'DNI inválido',
                'fecha inválida',
            ],
            [
                null,
                '20987654322',
                null,
                null,
                null,
                null,
            ],
        ], [
            'RAZÓN SOCIAL',
            'RUC',
            'CORREO',
            'N° DE TRABAJADORES',
            'DNI ENCARGADO',
            'FECHA',
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListMasterClients::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('clientes-con-campos-opcionales-invalidos.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertNotified(Notification::make()
                    ->title('Importación completada')
                    ->body('1 cliente procesado: 1 nuevo y 0 actualizados. 1 fila omitida por falta de datos de identificación o nombre para crear el cliente. Se omitieron valores no válidos en campos opcionales: RUC: 1, correo: 1, número de trabajadores: 1, DNI del encargado: 1, fecha: 1.')
                    ->warning());
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $client = MasterClient::query()->where('legal_name', 'CLIENTE CON DATOS OPCIONALES INVÁLIDOS')->firstOrFail();

        $this->assertNull($client->tax_id);
        $this->assertNull($client->email);
        $this->assertNull($client->employee_count);
        $this->assertNull($client->contact_person_dni);
        $this->assertNull($client->record_date);
        $this->assertSame(1, MasterClient::query()->count());
    }

    public function test_import_updates_a_client_repeated_by_identity_instead_of_duplicating_it(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        Company::query()->create(['legal_name' => 'Empresa de importación']);
        $filePath = $this->createSpreadsheet([
            $this->clientRow([
                'legal_name' => 'Cliente con RUC repetido',
                'tax_id' => '20987654321',
                'phone' => '999111222',
            ]),
            $this->clientRow([
                'id' => 2,
                'legal_name' => 'Cliente actualizado desde fila repetida',
                'tax_id' => '20987654321',
                'phone' => '999333444',
            ]),
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListMasterClients::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('clientes-repetidos.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors();
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $client = MasterClient::query()->where('tax_id', '20987654321')->firstOrFail();

        $this->assertSame(1, MasterClient::query()->count());
        $this->assertSame('CLIENTE ACTUALIZADO DESDE FILA REPETIDA', $client->legal_name);
        $this->assertSame('999333444', $client->phone);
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
            'status' => 'PENDIENTE DE VALIDACIÓN',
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
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $role->update(['area_id' => $area->getKey()]);
        $user->assignRole($role);
        $area->companies()->attach($company);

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
        $area = Area::query()->where('nombre', 'Administración')->firstOrFail();
        $role->update(['area_id' => $area->getKey()]);
        $user->assignRole($role);
        $area->companies()->attach($manageableCompany);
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

    public function test_company_manager_cannot_change_client_email_password_through_import(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $role = Role::query()->where('name', 'admin_empresa')->firstOrFail();
        $company = Company::query()->create(['legal_name' => 'Empresa administrada']);
        $area = Area::query()->where('nombre', 'Administración')->firstOrFail();
        $role->update(['area_id' => $area->getKey()]);
        $user->assignRole($role);
        $area->companies()->attach($company);
        $otherUser = User::factory()->create();
        $client = MasterClient::query()->create([
            'created_by' => $otherUser->getKey(),
            'legal_name' => 'Cliente con contraseña protegida',
            'tax_id' => '20111111111',
            'email_password' => 'SecretAlreadyStored123',
        ]);
        CompanyClient::query()->create([
            'company_id' => $company->getKey(),
            'master_client_id' => $client->getKey(),
        ]);
        $filePath = $this->createSpreadsheet([
            [
                'Cliente actualizado por gerente',
                '20111111111',
                'NewSecretFromWorkbook123',
            ],
        ], [
            'RAZÓN SOCIAL',
            'RUC',
            'CONTRASEÑA DE CORREO',
        ]);

        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        try {
            Livewire::test(ListMasterClients::class)
                ->mountAction('importExcel')
                ->set('mountedActions.0.data.file', UploadedFile::fake()
                    ->createWithContent('cliente-con-campo-protegido.xlsx', file_get_contents($filePath))
                    ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
                ->callMountedAction()
                ->assertHasNoFormErrors()
                ->assertNotified(Notification::make()
                    ->title('Importación completada')
                    ->body('1 cliente procesado: 0 nuevos y 1 actualizado. Se ignoraron las contraseñas de correo porque tu rol no puede administrarlas.')
                    ->warning());
        } finally {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $client->refresh();

        $this->assertSame('CLIENTE ACTUALIZADO POR GERENTE', $client->legal_name);
        $this->assertSame('SecretAlreadyStored123', $client->email_password);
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
        $area = Area::query()->where('nombre', 'Administración')->firstOrFail();
        $role->update(['area_id' => $area->getKey()]);
        $user->assignRole($role);
        $area->companies()->attach($company);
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
     * @param  list<list<mixed>>  $preambleRows
     */
    private function createSpreadsheet(
        array $rows,
        ?array $headings = null,
        array $preambleRows = [],
    ): string {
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
            ...$preambleRows,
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

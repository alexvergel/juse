<?php

namespace Tests\Feature\Filament\Resources\CompanyClients;

use App\Filament\Resources\CompanyClients\CompanyClientResource;
use App\Filament\Resources\CompanyClients\Pages\AssignCompanyClients;
use App\Filament\Resources\CompanyClients\Pages\EditCompanyClient;
use App\Filament\Resources\CompanyClients\Pages\ListCompanyClients;
use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Filament\Resources\MasterClients\Pages\CreateMasterClient;
use App\Filament\Resources\MasterClients\Pages\EditMasterClient;
use App\Filament\Resources\MasterClients\Pages\ListMasterClients;
use App\Models\Area;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\MasterClient;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Hidden;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CompanyClientResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_register_a_client_without_assigning_it_to_a_company(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateMasterClient::class)
            ->assertFormFieldDoesNotExist('company_id')
            ->fillForm([
                'legal_name' => 'Cliente de prueba S.A.C.',
                'status' => MasterClient::STATUS_REVIEW,
                'tax_id' => '20123456789',
                'fiscal_address' => 'Domicilio fiscal de prueba',
                'email' => 'cliente@example.test',
                'phone' => '999111222',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(MasterClientResource::getUrl('index'));

        $masterClient = MasterClient::query()->sole();

        $this->assertDatabaseHas('master_clients', [
            'id' => $masterClient->getKey(),
            'created_by' => $admin->getKey(),
            'legal_name' => 'CLIENTE DE PRUEBA S.A.C.',
            'status' => MasterClient::STATUS_REVIEW,
            'tax_id' => '20123456789',
            'fiscal_address' => 'DOMICILIO FISCAL DE PRUEBA',
            'email' => 'cliente@example.test',
            'phone' => '999111222',
        ]);
        $this->assertSame('CLI-0001', $masterClient->client_code);
        $this->assertDatabaseCount('company_clients', 0);
    }

    public function test_client_catalog_shows_assigned_and_unassigned_clients(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa disponible']);
        $masterClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Cliente pendiente de asignación',
            'tax_id' => '20123456789',
        ]);
        $assignedMasterClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Cliente ya asignado',
            'tax_id' => '20123456788',
        ]);
        CompanyClient::query()->create([
            'company_id' => $company->getKey(),
            'master_client_id' => $assignedMasterClient->getKey(),
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListMasterClients::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$masterClient, $assignedMasterClient])
            ->assertSee('Activo')
            ->assertDontSee('Sin asignar');
    }

    public function test_client_catalog_displays_all_client_states(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $clients = collect([
            [MasterClient::STATUS_ACTIVE, 'Cliente activo'],
            [MasterClient::STATUS_REVIEW, 'Cliente en revisión'],
            [MasterClient::STATUS_INACTIVE, 'Cliente de baja'],
        ])->map(fn (array $data): MasterClient => MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'status' => $data[0],
            'legal_name' => $data[1],
        ]));

        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListMasterClients::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords($clients)
            ->assertSee('Activo')
            ->assertSee('En revisión')
            ->assertSee('De baja');
    }

    public function test_empty_client_catalog_does_not_show_the_assignment_empty_state(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListMasterClients::class)
            ->call('loadTable')
            ->assertSee('No hay clientes registrados')
            ->assertDontSee('No hay clientes asignados');
    }

    public function test_client_catalog_limits_records_to_owned_unassigned_or_viewable_company_clients(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $visibleCompany = Company::query()->create(['legal_name' => 'Empresa visible']);
        $hiddenCompany = Company::query()->create(['legal_name' => 'Empresa restringida']);
        $role = Role::query()->create([
            'name' => 'client_viewer',
            'guard_name' => 'web',
            'area_id' => Area::query()->where('nombre', 'Cotización')->valueOrFail('id'),
        ]);
        $role->givePermissionTo(Permission::findByName('clients.view', 'web'));
        $user->assignRole($role);
        $role->area->companies()->attach($visibleCompany);
        $visibleClient = MasterClient::query()->create(['legal_name' => 'B cliente visible']);
        CompanyClient::query()->create([
            'company_id' => $visibleCompany->getKey(),
            'master_client_id' => $visibleClient->getKey(),
            'status' => CompanyClient::STATUS_ACTIVE,
        ]);
        CompanyClient::query()->create([
            'company_id' => $hiddenCompany->getKey(),
            'master_client_id' => $visibleClient->getKey(),
            'status' => CompanyClient::STATUS_INACTIVE,
        ]);
        $ownedUnassignedClient = MasterClient::query()->create([
            'created_by' => $user->getKey(),
            'legal_name' => 'A cliente propio',
        ]);
        MasterClient::query()->create(['legal_name' => 'Cliente de otro usuario']);
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        $visibleClientIds = MasterClientResource::getEloquentQuery()->pluck('id')->all();
        $expectedClientIds = [$ownedUnassignedClient->getKey(), $visibleClient->getKey()];
        sort($visibleClientIds);
        sort($expectedClientIds);

        $this->assertSame($expectedClientIds, $visibleClientIds);

        Livewire::test(ListMasterClients::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$ownedUnassignedClient, $visibleClient])
            ->assertSee('Activo')
            ->assertDontSee('De baja');
    }

    public function test_user_without_client_management_cannot_open_the_assignment_page(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('catalog_manager');
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        $this->get(MasterClientResource::getUrl('assign'))
            ->assertForbidden();
    }

    public function test_assignment_screen_shows_existing_clients_and_a_company_filtered_link(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa con clientes asignados']);
        $assignedClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Cliente ya asignado',
        ]);
        $availableClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Cliente disponible',
        ]);
        CompanyClient::query()->create([
            'company_id' => $company->getKey(),
            'master_client_id' => $assignedClient->getKey(),
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(AssignCompanyClients::class)
            ->set('companyId', (string) $company->getKey())
            ->assertSeeText('Clientes asignados a Empresa con clientes asignados:')
            ->assertSeeText('1')
            ->assertSee(CompanyClientResource::getUrl('index', ['empresa' => $company->getKey()]), false)
            ->assertSeeText('Clientes por asignar')
            ->assertSee('xl:grid-cols-4', false)
            ->assertSeeText($availableClient->legal_name)
            ->set('selectedClientIds', [$availableClient->id])
            ->call('switchList', true)
            ->assertSeeText($assignedClient->legal_name)
            ->set('removeIds', [$assignedClient->id])
            ->call('applyChanges')
            ->assertHasNoErrors();

        $this->assertEquals([$availableClient->id], $company->clients()->pluck('master_client_id')->all());
        $this->assertModelExists($assignedClient);
    }

    public function test_client_catalog_edits_master_data_without_changing_company_assignment_data(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa de edición']);
        $masterClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Cliente original',
            'tax_id' => '20111111111',
        ]);
        $companyClient = CompanyClient::query()->create([
            'company_id' => $company->getKey(),
            'master_client_id' => $masterClient->getKey(),
            'delivery_address' => 'Dirección de entrega',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(EditMasterClient::class, ['record' => $masterClient->getKey()])
            ->fillForm([
                'legal_name' => 'Cliente actualizado',
                'status' => MasterClient::STATUS_INACTIVE,
                'tax_id' => '20111111111',
                'fiscal_address' => 'Nuevo domicilio fiscal',
                'email' => 'contacto@example.test',
                'phone' => '999333444',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('master_clients', [
            'id' => $masterClient->getKey(),
            'legal_name' => 'CLIENTE ACTUALIZADO',
            'status' => MasterClient::STATUS_INACTIVE,
            'fiscal_address' => 'NUEVO DOMICILIO FISCAL',
            'email' => 'contacto@example.test',
            'phone' => '999333444',
        ]);
        $this->assertDatabaseHas('company_clients', [
            'id' => $companyClient->getKey(),
            'delivery_address' => 'Dirección de entrega',
        ]);
    }

    public function test_super_admin_can_delete_an_unassigned_client_from_the_catalog(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $masterClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Cliente para eliminar',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListMasterClients::class)
            ->callAction(TestAction::make('delete')->table($masterClient))
            ->assertHasNoFormErrors();

        $this->assertModelMissing($masterClient);
    }

    public function test_assigned_clients_cannot_be_deleted_from_the_catalog(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa activa']);
        $masterClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Cliente asignado',
        ]);
        CompanyClient::query()->create([
            'company_id' => $company->getKey(),
            'master_client_id' => $masterClient->getKey(),
        ]);
        $this->actingAs($admin);

        $this->assertFalse($admin->can('delete', $masterClient));
        $this->assertModelExists($masterClient);
    }

    public function test_super_admin_can_assign_an_existing_client_to_a_company(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa de asignación']);
        $masterClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Cliente pendiente',
            'tax_id' => '20123456789',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(AssignCompanyClients::class)
            ->set('companyId', (string) $company->getKey())
            ->set('selectedClientIds', [(string) $masterClient->getKey()])
            ->call('confirmAssignment')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('company_clients', [
            'company_id' => $company->getKey(),
            'master_client_id' => $masterClient->getKey(),
            'status' => CompanyClient::STATUS_ACTIVE,
        ]);
    }

    public function test_company_manager_cannot_assign_clients_to_an_unassigned_company(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $role = Role::query()->where('name', 'admin_empresa')->firstOrFail();
        $manageableCompany = Company::query()->create(['legal_name' => 'Empresa administrada']);
        $unassignedCompany = Company::query()->create(['legal_name' => 'Empresa no asignada']);
        $user->assignRole($role);
        $role->area->companies()->attach($manageableCompany);
        $masterClient = MasterClient::query()->create([
            'created_by' => $user->getKey(),
            'legal_name' => 'Cliente de la empresa',
        ]);
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        Livewire::test(AssignCompanyClients::class)
            ->set('companyId', (string) $unassignedCompany->getKey())
            ->set('selectedClientIds', [(string) $masterClient->getKey()])
            ->call('confirmAssignment')
            ->assertHasErrors(['companyId']);

        $this->assertDatabaseCount('company_clients', 0);
    }

    public function test_selected_master_client_can_be_edited_and_the_company_association_updated(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa de edición']);
        $masterClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Cliente original',
            'tax_id' => '20111111111',
        ]);
        $companyClient = CompanyClient::query()->create([
            'company_id' => $company->getKey(),
            'master_client_id' => $masterClient->getKey(),
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(EditCompanyClient::class, ['record' => $companyClient->getKey()])
            ->assertFormFieldExists(
                'company_id',
                fn (Hidden $field): bool => ! $field->isDehydrated(),
            )
            ->callFormComponentAction('master_client_id', 'editOption', [
                'legal_name' => 'Cliente actualizado',
                'status' => MasterClient::STATUS_REVIEW,
                'tax_id' => '20111111111',
                'fiscal_address' => 'Nuevo domicilio fiscal',
                'email' => 'contacto@example.test',
                'phone' => '999333444',
            ])
            ->assertHasNoFormErrors()
            ->fillForm([
                'status' => CompanyClient::STATUS_INACTIVE,
                'productive_site_address' => 'Nueva sede productiva',
                'deposit_address' => 'Nuevo depósito',
                'invoice_documents' => 'Nueva recepción',
                'grr' => 'Nueva referencia',
                'requester_area' => 'Nueva área',
                'contact_person' => 'Nuevo encargado',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('master_clients', [
            'id' => $masterClient->getKey(),
            'legal_name' => 'CLIENTE ACTUALIZADO',
            'status' => MasterClient::STATUS_REVIEW,
            'fiscal_address' => 'NUEVO DOMICILIO FISCAL',
            'email' => 'contacto@example.test',
            'phone' => '999333444',
        ]);
        $this->assertDatabaseHas('company_clients', [
            'id' => $companyClient->getKey(),
            'status' => CompanyClient::STATUS_INACTIVE,
            'productive_site_address' => 'NUEVA SEDE PRODUCTIVA',
            'deposit_address' => 'NUEVO DEPÓSITO',
            'invoice_documents' => 'NUEVA RECEPCIÓN',
            'grr' => 'NUEVA REFERENCIA',
            'requester_area' => 'NUEVA ÁREA',
            'contact_person' => 'NUEVO ENCARGADO',
        ]);
    }

    public function test_client_list_and_detail_show_the_client_code_and_business_information(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa visible']);
        $masterClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Cliente visible',
            'tax_id' => '20122222222',
            'fiscal_address' => 'Domicilio fiscal visible',
            'email' => 'visible@example.test',
            'phone' => '999555666',
        ]);
        $companyClient = CompanyClient::query()->create([
            'company_id' => $company->getKey(),
            'master_client_id' => $masterClient->getKey(),
            'status' => CompanyClient::STATUS_ACTIVE,
            'requester_area' => 'Área visible',
            'contact_person' => 'Encargado visible',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListCompanyClients::class)
            ->call('loadTable')
            ->assertCanSeeTableRecords([$companyClient])
            ->assertSeeText('CLI-0001')
            ->assertActionExists(TestAction::make('view')->table($companyClient))
            ->assertTableActionHasUrl(
                'view',
                CompanyClientResource::getUrl('view', ['record' => $companyClient]),
                $companyClient,
            );

        $this->get(CompanyClientResource::getUrl('view', ['record' => $companyClient]))
            ->assertOk()
            ->assertSeeText('Identificación y contacto')
            ->assertSeeText('Operación y entrega')
            ->assertSeeText('Cliente visible')
            ->assertSeeText('Domicilio fiscal visible')
            ->assertSeeText('Área visible')
            ->assertSeeText('Encargado visible');
    }

    public function test_client_status_must_be_one_of_the_supported_values(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $company = Company::query()->create(['legal_name' => 'Empresa con estado inválido']);
        $masterClient = MasterClient::query()->create([
            'created_by' => $admin->getKey(),
            'legal_name' => 'Cliente de prueba',
        ]);
        $companyClient = CompanyClient::query()->create([
            'company_id' => $company->getKey(),
            'master_client_id' => $masterClient->getKey(),
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(EditCompanyClient::class, ['record' => $companyClient->getKey()])
            ->fillForm(['status' => 'DESCONOCIDO'])
            ->call('save')
            ->assertHasFormErrors(['status']);

        $this->assertDatabaseHas('company_clients', [
            'id' => $companyClient->getKey(),
            'status' => CompanyClient::STATUS_ACTIVE,
        ]);
    }

    public function test_client_directory_only_returns_records_for_companies_the_user_can_view(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $visibleCompany = Company::query()->create(['legal_name' => 'Empresa visible']);
        $hiddenCompany = Company::query()->create(['legal_name' => 'Empresa restringida']);
        $role = Role::query()->create([
            'name' => 'client_viewer',
            'guard_name' => 'web',
            'area_id' => Area::query()->where('nombre', 'Cotización')->valueOrFail('id'),
        ]);
        $role->givePermissionTo(Permission::findByName('clients.view', 'web'));
        $user->assignRole($role);
        $role->area->companies()->attach($visibleCompany);
        $visibleClient = MasterClient::query()->create(['legal_name' => 'Cliente visible']);
        $hiddenClient = MasterClient::query()->create(['legal_name' => 'Cliente restringido']);
        $visibleAssociation = CompanyClient::query()->create([
            'company_id' => $visibleCompany->getKey(),
            'master_client_id' => $visibleClient->getKey(),
        ]);
        CompanyClient::query()->create([
            'company_id' => $hiddenCompany->getKey(),
            'master_client_id' => $hiddenClient->getKey(),
        ]);
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        $visibleAssociationIds = CompanyClientResource::getEloquentQuery()
            ->pluck('company_clients.id')
            ->all();

        $this->assertSame([$visibleAssociation->getKey()], $visibleAssociationIds);
    }
}

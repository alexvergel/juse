<?php

namespace Tests\Feature\Filament\Resources\MasterClients;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Filament\Resources\MasterClients\Pages\CreateMasterClient;
use App\Filament\Resources\MasterClients\Pages\EditMasterClient;
use App\Filament\Resources\MasterClients\Pages\ListMasterClients;
use App\Filament\Resources\ResourceNavigation;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\MasterClient;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class MasterClientResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_save_client_registration_details_without_email_password_field(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateMasterClient::class)
            ->assertFormFieldDoesNotExist('dni')
            ->assertFormFieldExists('logo_path')
            ->assertFormFieldDoesNotExist('email_password')
            ->assertDontSee('Regresar')
            ->fillForm([
                'legal_name' => 'Cliente de registro completo',
                'tax_id' => '20123456789',
                'employee_count' => 19,
                'primary_activity' => 'SERVICIOS MINEROS',
                'secondary_activity' => 'VENTA DE SUMINISTROS',
                'reinfo' => 'INSCRITO',
                'tax_registry_status' => 'RETENCIÓN Y BUENOS CONTRIBUYENTES',
                'fiscal_address' => 'AVENIDA PRINCIPAL 123',
                'productive_site_address' => 'SEDE PRODUCTIVA',
                'deposit_address' => 'DEPÓSITO CENTRAL',
                'invoice_documents' => 'FACTURA Y GUÍA',
                'grr' => 'GUÍA DE REMISIÓN',
                'transport_assumed_by' => 'CLIENTE',
                'phone' => '987654321',
                'email' => 'contacto@cliente.test',
                'requester_area' => 'COMPRAS',
                'contact_person' => 'ENCARGADO DE COMPRAS',
                'contact_person_dni' => '23456789',
                'manager' => 'GERENTE GENERAL',
                'notes' => 'REGISTRO DE PRUEBA',
                'record_date' => '2024-05-19',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(MasterClientResource::getUrl('index'));

        $client = MasterClient::query()
            ->where('legal_name', 'CLIENTE DE REGISTRO COMPLETO')
            ->firstOrFail();

        $this->assertDatabaseHas('master_clients', [
            'id' => $client->getKey(),
            'employee_count' => 19,
            'primary_activity' => 'SERVICIOS MINEROS',
            'secondary_activity' => 'VENTA DE SUMINISTROS',
            'reinfo' => 'INSCRITO',
            'tax_registry_status' => 'RETENCIÓN Y BUENOS CONTRIBUYENTES',
            'productive_site_address' => 'SEDE PRODUCTIVA',
            'deposit_address' => 'DEPÓSITO CENTRAL',
            'invoice_documents' => 'FACTURA Y GUÍA',
            'grr' => 'GUÍA DE REMISIÓN',
            'transport_assumed_by' => 'CLIENTE',
            'requester_area' => 'COMPRAS',
            'contact_person' => 'ENCARGADO DE COMPRAS',
            'contact_person_dni' => '23456789',
            'manager' => 'GERENTE GENERAL',
            'notes' => 'REGISTRO DE PRUEBA',
        ]);
        $this->assertSame('2024-05-19', $client->record_date->toDateString());

        $activity = Activity::query()
            ->where('subject_type', MasterClient::class)
            ->where('subject_id', $client->getKey())
            ->firstOrFail();

        Livewire::test(EditMasterClient::class, ['record' => $client->getKey()])
            ->assertFormFieldDoesNotExist('email_password')
            ->assertDontSee('Regresar')
            ->fillForm([
                'employee_count' => 20,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(20, $client->fresh()->employee_count);
    }

    public function test_previous_page_url_stays_local_for_a_previous_client_view_and_preserves_filters(): void
    {
        Filament::setCurrentPanel('administracion');
        $indexPath = parse_url(MasterClientResource::getUrl('index'), PHP_URL_PATH);
        $this->assertIsString($indexPath);
        $previousPath = rtrim($indexPath, '/').'/42';
        request()->headers->set('referer', 'https://outside.test'.$previousPath.'?empresa=7');

        $this->assertSame(
            request()->getSchemeAndHttpHost().$previousPath.'?empresa=7',
            ResourceNavigation::getPreviousPageUrl(MasterClientResource::getUrl('index')),
        );
    }

    public function test_previous_page_url_falls_back_to_the_requested_resource_list_when_previous_route_is_outside_it(): void
    {
        Filament::setCurrentPanel('administracion');
        request()->headers->set('referer', 'https://outside.test/administracion/empresas');

        $this->assertSame(
            CompanyResource::getUrl('index'),
            ResourceNavigation::getPreviousPageUrl(CompanyResource::getUrl('index')),
        );
    }

    public function test_super_admin_can_upload_a_client_logo(): void
    {
        Storage::fake('public');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateMasterClient::class)
            ->fillForm([
                'legal_name' => 'Cliente con logotipo',
                'logo_path' => UploadedFile::fake()->image('logo.png', 120, 120),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $client = MasterClient::query()
            ->where('legal_name', 'CLIENTE CON LOGOTIPO')
            ->firstOrFail();
        $logoPath = $client->getAttribute('logo_path');

        $this->assertIsString($logoPath);
        $this->assertStringStartsWith('client-logos/', $logoPath);
        $this->assertSame('webp', pathinfo($logoPath, PATHINFO_EXTENSION));
        $this->assertSame('logo.webp', basename($logoPath));
        Storage::disk('public')->assertExists($logoPath);
    }

    public function test_master_client_table_does_not_show_the_client_dni_column(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        MasterClient::query()->create([
            'legal_name' => 'Cliente sin DNI visible',
            'dni' => '12345678',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(ListMasterClients::class)
            ->call('loadTable')
            ->assertTableColumnDoesNotExist('dni')
            ->assertTableColumnDoesNotExist('phone')
            ->assertTableColumnDoesNotExist('email')
            ->assertTableColumnExists('logo_path')
            ->assertTableActionExists('view')
            ->assertSee('--cols-md: repeat(2, minmax(0, 1fr))', false)
            ->assertSee('--cols-xl: repeat(3, minmax(0, 1fr))', false)
            ->assertSee('--cols-2xl: repeat(5, minmax(0, 1fr))', false);
    }

    public function test_super_admin_can_view_all_client_detail_fields(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $client = MasterClient::query()->create([
            'legal_name' => 'Cliente con detalle completo',
            'tax_id' => '20123456789',
            'dni' => '12345678',
            'phone' => '987654321',
            'email' => 'detalle@cliente.test',
            'fiscal_address' => 'AV. PRINCIPAL 123',
            'employee_count' => 19,
            'primary_activity' => 'SERVICIOS MINEROS',
            'secondary_activity' => 'VENTA DE SUMINISTROS',
            'productive_site_address' => 'SEDE PRODUCTIVA',
            'deposit_address' => 'DEPÓSITO CENTRAL',
            'requester_area' => 'COMPRAS',
            'contact_person' => 'ENCARGADO DE COMPRAS',
            'contact_person_dni' => '23456789',
            'manager' => 'GERENTE GENERAL',
            'notes' => 'DETALLE DE PRUEBA',
        ]);
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $this->get(MasterClientResource::getUrl('view', ['record' => $client]))
            ->assertOk()
            ->assertSee('Regresar')
            ->assertSeeText('Datos registrales y contacto')
            ->assertSeeText('Actividad y situación en padrones')
            ->assertSeeText('Direcciones y operación')
            ->assertSeeText('Responsables y seguimiento')
            ->assertSeeText('SERVICIOS MINEROS')
            ->assertSeeText('ENCARGADO DE COMPRAS')
            ->assertSeeText('DETALLE DE PRUEBA')
            ->assertSeeText('987654321')
            ->assertSeeText('detalle@cliente.test')
            ->assertDontSeeText('Contraseña del correo');
    }

    public function test_client_manager_cannot_view_or_save_the_client_email_password(): void
    {
        $this->seed(AccessControlSeeder::class);
        $manager = User::factory()->create();
        $manager->assignRole('admin_empresa');
        $company = Company::query()->create(['legal_name' => 'Empresa administrada']);
        $role = Role::query()->where('name', 'admin_empresa')->firstOrFail();
        $role->area->companies()->attach($company);
        $client = MasterClient::query()->create([
            'created_by' => $manager->getKey(),
            'legal_name' => 'Cliente con datos restringidos',
        ]);
        CompanyClient::query()->create([
            'company_id' => $company->getKey(),
            'master_client_id' => $client->getKey(),
        ]);
        $this->actingAs($manager);
        Filament::setCurrentPanel('administracion');

        $this->get(MasterClientResource::getUrl('edit', ['record' => $client]))
            ->assertOk()
            ->assertDontSee('data.email_password');

        Livewire::test(EditMasterClient::class, ['record' => $client->getKey()])
            ->set('data.email_password', 'unauthorized-example-secret')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull(
            DB::table('master_clients')->where('id', $client->getKey())->value('email_password'),
        );

        Livewire::test(CreateMasterClient::class)
            ->fillForm(['legal_name' => 'Cliente creado por gerente'])
            ->set('data.email_password', 'unauthorized-create-secret')
            ->call('create')
            ->assertHasNoFormErrors();

        $createdClient = MasterClient::query()
            ->where('legal_name', 'CLIENTE CREADO POR GERENTE')
            ->firstOrFail();

        $this->assertNull(
            DB::table('master_clients')->where('id', $createdClient->getKey())->value('email_password'),
        );
    }

    public function test_client_form_rejects_a_contact_dni_that_does_not_have_eight_digits(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(CreateMasterClient::class)
            ->fillForm([
                'legal_name' => 'Cliente con DNI inválido',
                'contact_person_dni' => '1234',
            ])
            ->call('create')
            ->assertHasFormErrors(['contact_person_dni' => 'regex']);

        $this->assertDatabaseMissing('master_clients', [
            'legal_name' => 'CLIENTE CON DNI INVÁLIDO',
        ]);
    }
}

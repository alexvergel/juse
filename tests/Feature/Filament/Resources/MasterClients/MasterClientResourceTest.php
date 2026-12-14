<?php

namespace Tests\Feature\Filament\Resources\MasterClients;

use App\Filament\Resources\MasterClients\MasterClientResource;
use App\Filament\Resources\MasterClients\Pages\CreateMasterClient;
use App\Filament\Resources\MasterClients\Pages\EditMasterClient;
use App\Models\Company;
use App\Models\CompanyClient;
use App\Models\CompanyMembership;
use App\Models\MasterClient;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class MasterClientResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_save_client_registration_details_and_keep_the_email_password_private(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');
        $emailPassword = 'example-client-mail-password-2026';

        Livewire::test(CreateMasterClient::class)
            ->fillForm([
                'legal_name' => 'Cliente de registro completo',
                'tax_id' => '20123456789',
                'dni' => '12345678',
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
                'email_password' => $emailPassword,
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

        $this->assertNotSame(
            $emailPassword,
            DB::table('master_clients')->where('id', $client->getKey())->value('email_password'),
        );
        $this->assertSame($emailPassword, $client->email_password);
        $this->assertArrayNotHasKey('email_password', $client->toArray());

        $activity = Activity::query()
            ->where('subject_type', MasterClient::class)
            ->where('subject_id', $client->getKey())
            ->firstOrFail();

        $this->assertStringNotContainsString($emailPassword, $activity->properties->toJson());

        Livewire::test(EditMasterClient::class, ['record' => $client->getKey()])
            ->assertSet('data.email_password', null)
            ->fillForm([
                'employee_count' => 20,
                'email_password' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($emailPassword, $client->fresh()->email_password);
        $this->assertSame(20, $client->fresh()->employee_count);
    }

    public function test_client_manager_cannot_view_or_save_the_client_email_password(): void
    {
        $this->seed(AccessControlSeeder::class);
        $manager = User::factory()->create();
        $manager->assignRole('admin_empresa');
        $company = Company::query()->create(['legal_name' => 'Empresa administrada']);
        $role = Role::query()->where('name', 'admin_empresa')->firstOrFail();
        CompanyMembership::query()->create([
            'company_id' => $company->getKey(),
            'user_id' => $manager->getKey(),
            'role_id' => $role->getKey(),
        ]);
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

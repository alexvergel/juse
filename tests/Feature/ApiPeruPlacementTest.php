<?php

namespace Tests\Feature;

use App\Filament\Pages\GlobalQuotationSettings;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\MasterClients\Pages\CreateMasterClient;
use App\Filament\Resources\MasterClients\Pages\EditMasterClient;
use App\Models\Company;
use App\Models\CompanyRucLookup;
use App\Models\MasterClient;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ApiPeruPlacementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_query_ruc_from_a_client_form_and_save_client_data(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([
            'api.apiperu.pe/ruc' => Http::response([
                'success' => true,
                'message' => 'exito',
                'data' => [
                    'ruc' => '20123456789',
                    'nombre_o_razon_social' => 'PEREZ GOMEZ, ANA MARIA',
                    'estado' => 'ACTIVO',
                    'condicion' => 'HABIDO',
                    'direccion_completa' => 'AV. PRUEBA 123, LIMA',
                    'actividades_economicas' => [
                        'actividad_economica_rev4_principal' => 'SERVICIOS DE PRUEBA',
                        'actividad_economica_rev3_secundaria' => 'COMERCIO DE PRUEBA',
                        'numero_trabajadores' => '12',
                    ],
                ],
            ]),
        ]);

        Livewire::test(CreateMasterClient::class)
            ->assertFormFieldDoesNotExist('dni')
            ->fillForm(['tax_id' => '20123456789'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'api',
                'admin_password' => 'password',
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.legal_name', 'PEREZ GOMEZ, ANA MARIA')
            ->assertSet('data.fiscal_address', 'AV. PRUEBA 123, LIMA')
            ->assertSet('data.tax_registry_status', 'ACTIVO - HABIDO')
            ->assertSet('data.primary_activity', 'SERVICIOS DE PRUEBA')
            ->assertSet('data.secondary_activity', 'COMERCIO DE PRUEBA')
            ->assertSet('data.employee_count', 12)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('master_clients', [
            'legal_name' => 'PEREZ GOMEZ, ANA MARIA',
            'tax_id' => '20123456789',
            'fiscal_address' => 'AV. PRUEBA 123, LIMA',
            'tax_registry_status' => 'ACTIVO - HABIDO',
            'primary_activity' => 'SERVICIOS DE PRUEBA',
            'secondary_activity' => 'COMERCIO DE PRUEBA',
            'employee_count' => 12,
        ]);
        $this->assertDatabaseMissing('master_clients', [
            'tax_id' => '20123456789',
            'dni' => '12345678',
        ]);
        $this->assertDatabaseMissing('company_ruc_lookups', [
            'tax_id' => '20123456789',
        ]);

        $client = MasterClient::query()->where('tax_id', '20123456789')->firstOrFail();
        Livewire::test(EditMasterClient::class, ['record' => $client->getKey()])
            ->assertSet('data.legal_name', 'PEREZ GOMEZ, ANA MARIA')
            ->assertFormFieldDoesNotExist('dni');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.apiperu.pe/ruc'
            && $request->hasHeader('Authorization', 'Bearer api-key-for-test')
            && $request['ruc'] === '20123456789');
        Http::assertSentCount(1);
    }

    public function test_client_can_load_saved_company_ruc_data_without_an_api_request(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([]);
        CompanyRucLookup::query()->create([
            'tax_id' => '20123456789',
            'main_data' => [
                'nombre_o_razon_social' => 'EMPRESA GUARDADA S.A.C.',
                'direccion_completa' => 'AV. GUARDADA 123',
                'estado' => 'ACTIVO',
                'condicion' => 'HABIDO',
            ],
            'establishments' => [],
            'representatives' => [],
            'establishments_error' => null,
            'representatives_error' => null,
            'fetched_at' => now(),
        ]);

        Livewire::test(CreateMasterClient::class)
            ->fillForm([
                'tax_id' => '20123456789',
                'legal_name' => 'NOMBRE MANUAL',
                'fiscal_address' => 'DOMICILIO MANUAL',
            ])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'system',
            ])
            ->assertSet('data.legal_name', 'NOMBRE MANUAL')
            ->assertSet('data.fiscal_address', 'DOMICILIO MANUAL')
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'system',
                'replace_existing_data' => true,
            ])
            ->assertSet('data.legal_name', 'EMPRESA GUARDADA S.A.C.')
            ->assertSet('data.fiscal_address', 'AV. GUARDADA 123')
            ->assertSet('data.tax_registry_status', 'ACTIVO - HABIDO');

        Http::assertNothingSent();
    }

    public function test_system_lookup_without_saved_client_ruc_data_does_not_send_an_api_request(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([]);

        Livewire::test(CreateMasterClient::class)
            ->fillForm(['tax_id' => '20123456789'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'system',
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.legal_name', null);

        Http::assertNothingSent();
    }

    public function test_ruc_lookup_rejects_values_that_are_not_eleven_digits(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([]);

        Livewire::test(CreateMasterClient::class)
            ->fillForm(['tax_id' => '12345678'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'api',
                'admin_password' => 'password',
            ])
            ->assertHasErrors(['ruc']);

        Http::assertNothingSent();
    }

    public function test_wrong_ruc_password_blocks_the_api_request(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([]);

        Livewire::test(CreateMasterClient::class)
            ->fillForm(['tax_id' => '20123456789'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'api',
                'admin_password' => 'incorrect-password',
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.legal_name', null);

        Http::assertNothingSent();
    }

    public function test_reniec_result_maps_to_the_existing_client_contact_fields(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([
            'api.apiperu.pe/dni' => Http::response([
                'success' => true,
                'message' => 'exito',
                'data' => [
                    'nombre_completo' => 'PEREZ GOMEZ, ANA MARIA',
                    'codigo_verificacion' => '7',
                ],
            ]),
        ]);

        Livewire::test(CreateMasterClient::class)
            ->fillForm([
                'legal_name' => 'Cliente de prueba',
                'contact_person' => 'ENCARGADO REGISTRADO',
                'contact_person_dni' => '12345678',
            ])
            ->callFormComponentAction('contact_person_dni', 'lookupReniec', [
                'admin_password' => 'password',
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.contact_person', 'ENCARGADO REGISTRADO')
            ->callFormComponentAction('contact_person_dni', 'lookupReniec', [
                'admin_password' => 'password',
                'replace_existing_name' => true,
            ])
            ->assertSet('data.contact_person', 'PEREZ GOMEZ, ANA MARIA')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('master_clients', [
            'legal_name' => 'CLIENTE DE PRUEBA',
            'contact_person' => 'PEREZ GOMEZ, ANA MARIA',
            'contact_person_dni' => '12345678',
        ]);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.apiperu.pe/dni'
            && $request->hasHeader('Authorization', 'Bearer api-key-for-test')
            && $request['dni'] === '12345678');
        Http::assertSentCount(2);
    }

    public function test_wrong_reniec_password_blocks_the_contact_lookup(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([]);

        Livewire::test(CreateMasterClient::class)
            ->fillForm([
                'legal_name' => 'Cliente de prueba',
                'contact_person_dni' => '12345678',
            ])
            ->callFormComponentAction('contact_person_dni', 'lookupReniec', [
                'admin_password' => 'incorrect-password',
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.contact_person', null);

        Http::assertNothingSent();
    }

    public function test_super_admin_can_query_ruc_and_representatives_without_establishment_requests(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([
            'api.apiperu.pe/ruc' => Http::response([
                'success' => true,
                'message' => 'exito',
                'data' => [
                    'ruc' => '20123456789',
                    'nombre_o_razon_social' => 'EMPRESA DE PRUEBA S.A.C.',
                    'estado' => 'ACTIVO',
                    'condicion' => 'HABIDO',
                    'direccion_completa' => 'AV. PRUEBA 123, LIMA',
                    'departamento' => 'LIMA',
                    'ubigeo_sunat' => '130104',
                    'ubigeo' => '13-1301-130105',
                    'es_buen_contribuyente' => 'SI',
                ],
            ]),
            'api.apiperu.pe/ruc/representantes' => Http::response([
                'success' => true,
                'message' => 'exito',
                'data' => [
                    [
                        'tipo_de_documento' => 'DNI',
                        'numero_de_documento' => '1*****72',
                        'nombre' => 'ANA PRUEBA',
                        'cargo' => 'GERENTE GENERAL',
                        'fecha_desde' => '30/09/2020',
                    ],
                ],
            ]),
        ]);

        Livewire::test(CreateCompany::class)
            ->fillForm(['tax_id' => '20123456789'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'api',
                'admin_password' => 'password',
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.legal_name', 'EMPRESA DE PRUEBA')
            ->assertSet('data.legal_entity_type', 'S.A.C.')
            ->assertSet('data.fiscal_address', 'AV. PRUEBA 123, LIMA')
            ->assertSet('data.registry_status', 'ACTIVO')
            ->assertSet('data.tax_condition', 'HABIDO')
            ->assertSet('data.sunat_ubigeo', '130104')
            ->assertSet('data.ruc_representatives', [
                [
                    'tipo_de_documento' => 'DNI',
                    'numero_de_documento' => '1*****72',
                    'nombre' => 'ANA PRUEBA',
                    'cargo' => 'GERENTE GENERAL',
                    'fecha_desde' => '2020-09-30',
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('companies', [
            'legal_name' => 'EMPRESA DE PRUEBA S.A.C.',
            'tax_id' => '20123456789',
            'fiscal_address' => 'AV. PRUEBA 123, LIMA',
            'registry_status' => 'ACTIVO',
            'tax_condition' => 'HABIDO',
            'sunat_ubigeo' => '130104',
        ]);

        $company = Company::query()->where('tax_id', '20123456789')->firstOrFail();
        $lookup = CompanyRucLookup::query()->where('tax_id', '20123456789')->firstOrFail();

        $this->assertSame('20123456789', $lookup->tax_id);
        $this->assertSame('EMPRESA DE PRUEBA S.A.C.', $lookup->main_data['nombre_o_razon_social']);
        $this->assertSame([], $lookup->establishments);
        $this->assertSame('ANA PRUEBA', $lookup->representatives[0]['nombre']);
        $this->assertSame([
            [
                'tipo_de_documento' => 'DNI',
                'numero_de_documento' => '1*****72',
                'nombre' => 'ANA PRUEBA',
                'cargo' => 'GERENTE GENERAL',
                'fecha_desde' => '2020-09-30',
            ],
        ], $company->fresh()->ruc_representatives);

        Livewire::test(EditCompany::class, ['record' => $company->getKey()])
            ->assertSet('data.registry_status', 'ACTIVO')
            ->assertSet(
                'data.ruc_representatives',
                fn (array $state): bool => array_values($state)[0]['nombre'] === 'ANA PRUEBA',
            )
            ->fillForm(['tax_id' => '20123456789'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'system',
            ])
            ->assertSet('data.registry_status', 'ACTIVO');

        Http::assertSentCount(2);
    }

    public function test_system_lookup_rejects_a_ruc_without_saved_data_without_calling_api(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([]);

        Livewire::test(CreateCompany::class)
            ->fillForm(['tax_id' => '20123456789'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'system',
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.registry_status', null);

        Http::assertNothingSent();
    }

    public function test_ruc_lookup_maps_official_inactive_status_to_the_company_state(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([
            'api.apiperu.pe/ruc' => Http::response([
                'success' => true,
                'message' => 'exito',
                'data' => [
                    'ruc' => '20123456789',
                    'nombre_o_razon_social' => 'EMPRESA DE PRUEBA S.A.C.',
                    'estado' => 'BAJA DE OFICIO',
                ],
            ]),
            'api.apiperu.pe/ruc/representantes' => Http::response([
                'success' => true,
                'message' => 'exito',
                'data' => [],
            ]),
        ]);

        Livewire::test(CreateCompany::class)
            ->fillForm(['tax_id' => '20123456789'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'api',
                'admin_password' => 'password',
            ])
            ->assertSet('data.registry_status', 'BAJA DE OFICIO')
            ->assertSet('data.is_active', false);

        Http::assertSentCount(2);
    }

    public function test_wrong_ruc_password_blocks_every_api_endpoint(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([]);

        Livewire::test(CreateCompany::class)
            ->fillForm(['tax_id' => '20123456789'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'api',
                'admin_password' => 'incorrect-password',
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.registry_status', null);

        Http::assertNothingSent();
    }

    public function test_api_peru_representative_failure_does_not_hide_main_ruc_result(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([
            'api.apiperu.pe/ruc' => Http::response([
                'success' => true,
                'message' => 'exito',
                'data' => [
                    'ruc' => '20123456789',
                    'nombre_o_razon_social' => 'EMPRESA DE PRUEBA S.A.C.',
                ],
            ]),
            'api.apiperu.pe/ruc/representantes' => Http::response([
                'success' => false,
                'message' => 'No se encontró información',
            ], 404),
        ]);

        Livewire::test(CreateCompany::class)
            ->fillForm(['tax_id' => '20123456789'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'api',
                'admin_password' => 'password',
            ])
            ->assertSet('data.registry_status', null)
            ->assertSet('data.ruc_representatives', [])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'system',
            ])
            ->assertSet('data.registry_status', null);

        Http::assertSentCount(2);
    }

    public function test_exchange_rate_is_loaded_into_settings_but_requires_explicit_save(): void
    {
        $admin = $this->setUpSuperAdmin();
        $this->fakeApiPeru([
            'api.apiperu.pe/tipo_de_cambio' => Http::response([
                'success' => true,
                'message' => 'exito',
                'data' => [
                    'moneda' => 'USD',
                    'fecha_busqueda' => now()->subDay()->toDateString(),
                    'fecha_sunat' => now()->subDay()->toDateString(),
                    'compra' => '3.370',
                    'venta' => '3.381',
                ],
            ]),
        ]);
        $date = now()->subDay()->toDateString();

        $this->get('/administracion/configuracion')
            ->assertOk()
            ->assertSeeText('API Perú')
            ->assertSeeText('Consultar tipo de cambio')
            ->assertSeeText('Cuenta de API Perú')
            ->assertSee('https://apiperu.pe/login', false);

        $page = Livewire::test(GlobalQuotationSettings::class)
            ->set('exchangeDate', $date)
            ->set('exchangePassword', 'password')
            ->call('lookupExchangeRate')
            ->assertHasNoErrors()
            ->assertSet('exchangePassword', '')
            ->assertSet('data.exchange_rate', '3.381');

        Livewire::test(GlobalQuotationSettings::class)
            ->assertSet('data.exchange_rate', '3.381')
            ->assertSet('exchangeDate', $date);

        $this->assertDatabaseMissing('quotation_settings', [
            'exchange_rate' => '3.381000',
        ]);

        $page->call('save')->assertHasNoFormErrors();

        $this->assertDatabaseHas('quotation_settings', [
            'exchange_rate' => '3.381000',
        ]);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.apiperu.pe/tipo_de_cambio'
            && $request->hasHeader('Authorization', 'Bearer api-key-for-test')
            && $request['fecha'] === $date);
        Http::assertSentCount(1);
        $this->assertTrue($admin->hasRole('super_admin'));
    }

    public function test_wrong_exchange_rate_password_does_not_send_api_request(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([]);

        Livewire::test(GlobalQuotationSettings::class)
            ->set('exchangeDate', now()->subDay()->toDateString())
            ->set('exchangePassword', 'incorrect-password')
            ->call('lookupExchangeRate')
            ->assertHasErrors(['exchangePassword'])
            ->assertSet('exchangePassword', '');

        Http::assertNothingSent();
    }

    public function test_manual_exchange_rate_saved_after_an_api_lookup_is_not_overridden_by_the_session_cache(): void
    {
        $this->setUpSuperAdmin();
        $this->fakeApiPeru([
            'api.apiperu.pe/tipo_de_cambio' => Http::response([
                'success' => true,
                'message' => 'exito',
                'data' => [
                    'moneda' => 'USD',
                    'fecha_busqueda' => now()->subDay()->toDateString(),
                    'fecha_sunat' => now()->subDay()->toDateString(),
                    'compra' => '3.370',
                    'venta' => '3.381',
                ],
            ]),
        ]);

        Livewire::test(GlobalQuotationSettings::class)
            ->set('exchangeDate', now()->subDay()->toDateString())
            ->set('exchangePassword', 'password')
            ->call('lookupExchangeRate')
            ->fillForm(['exchange_rate' => '3.5'])
            ->call('save')
            ->assertHasNoFormErrors();

        Livewire::test(GlobalQuotationSettings::class)
            ->assertSet('data.exchange_rate', '3.500000');
    }

    public function test_existing_client_can_be_saved_without_a_dni_form_field(): void
    {
        $this->setUpSuperAdmin();
        $client = MasterClient::query()->create([
            'legal_name' => 'Cliente existente',
            'dni' => '12345678',
        ]);

        Livewire::test(EditMasterClient::class, ['record' => $client->getKey()])
            ->assertFormFieldDoesNotExist('dni')
            ->fillForm(['legal_name' => 'Cliente actualizado'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('master_clients', [
            'id' => $client->getKey(),
            'legal_name' => 'CLIENTE ACTUALIZADO',
            'dni' => '12345678',
        ]);
    }

    private function setUpSuperAdmin(): User
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        return $admin;
    }

    /**
     * @param  array<string, mixed>  $responses
     */
    private function fakeApiPeru(array $responses): void
    {
        config(['services.apiperu.key' => 'api-key-for-test']);
        Http::preventStrayRequests();
        Http::fake($responses);
    }
}

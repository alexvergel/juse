<?php

namespace Tests\Feature;

use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\MasterClients\Pages\CreateMasterClient;
use App\Models\CompanyRucLookup;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class MigoApiPlacementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_load_client_ruc_data_and_activities_from_migo(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        config(['services.migo.key' => 'migo-key-for-test']);
        Http::preventStrayRequests();
        Http::fake([
            'api.migo.pe/api/v1/ruc' => Http::response([
                'success' => true,
                'ruc' => '20616851871',
                'nombre_o_razon_social' => 'FERROJAS CIPRI S.A.C.',
                'estado_del_contribuyente' => 'ACTIVO',
                'condicion_de_domicilio' => 'HABIDO',
                'direccion' => 'CAL. FRANCISCO DE ZELA NRO. 1223 EL PORVENIR',
            ]),
            'api.migo.pe/api/v1/ruc/actividad/20616851871*' => Http::response([
                'success' => true,
                'ruc' => '20616851871',
                'actividad_economica_rev4_principal' => 'VENTA AL POR MAYOR DE MATERIALES DE CONSTRUCCIÓN',
                'actividad_economica_rev3_secundaria' => 'VENTA AL POR MAYOR DE MAQUINARIA',
                'numero_trabajadores' => '28',
            ]),
            'api.migo.pe/api/v1/ruc/representantes-legales' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'documento' => 'DNI',
                        'dni' => '48383654',
                        'nombre' => 'PEREZ VALVERDE VICTOR HUMBERTO',
                        'cargo' => 'GERENTE GENERAL',
                        'fecha' => '2024-08-22',
                    ],
                ],
            ]),
        ]);

        Livewire::test(CreateMasterClient::class)
            ->assertFormFieldDoesNotExist('dni')
            ->fillForm(['tax_id' => '20616851871'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'migo',
                'admin_password' => 'password',
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.legal_name', 'FERROJAS CIPRI S.A.C.')
            ->assertSet('data.fiscal_address', 'CAL. FRANCISCO DE ZELA NRO. 1223 EL PORVENIR')
            ->assertSet('data.tax_registry_status', 'ACTIVO - HABIDO')
            ->assertSet('data.primary_activity', 'VENTA AL POR MAYOR DE MATERIALES DE CONSTRUCCIÓN')
            ->assertSet('data.secondary_activity', 'VENTA AL POR MAYOR DE MAQUINARIA')
            ->assertSet('data.employee_count', 28)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('master_clients', [
            'legal_name' => 'FERROJAS CIPRI S.A.C.',
            'tax_id' => '20616851871',
            'employee_count' => 28,
            'tax_registry_status' => 'ACTIVO - HABIDO',
        ]);
        $lookup = CompanyRucLookup::query()->where('tax_id', '20616851871')->firstOrFail();
        $this->assertSame(
            'VENTA AL POR MAYOR DE MATERIALES DE CONSTRUCCIÓN',
            $lookup->main_data['actividades_economicas']['actividad_economica_rev4_principal'],
        );
        $this->assertSame(
            'PEREZ VALVERDE VICTOR HUMBERTO',
            $lookup->representatives[0]['nombre'],
        );

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.migo.pe/api/v1/ruc'
            && $request['token'] === 'migo-key-for-test'
            && $request['ruc'] === '20616851871');
        Http::assertSentCount(3);
    }

    public function test_super_admin_can_load_ruc_data_and_activities_from_migo(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        config(['services.migo.key' => 'migo-key-for-test']);
        Http::preventStrayRequests();
        Http::fake([
            'api.migo.pe/api/v1/ruc' => Http::response([
                'success' => true,
                'ruc' => '20616851871',
                'nombre_o_razon_social' => 'FERROJAS CIPRI S.A.C.',
                'estado_del_contribuyente' => 'ACTIVO',
                'condicion_de_domicilio' => 'HABIDO',
                'direccion' => 'CAL. FRANCISCO DE ZELA NRO. 1223 EL PORVENIR',
                'ubigeo' => '130102',
                'departamento' => 'LA LIBERTAD',
                'provincia' => 'TRUJILLO',
                'distrito' => 'EL PORVENIR',
            ]),
            'api.migo.pe/api/v1/ruc/actividad/20616851871*' => Http::response([
                'success' => true,
                'ruc' => '20616851871',
                'tipo' => 'SOCIEDAD ANONIMA CERRADA',
                'actividad_economica_rev4_principal' => 'VENTA AL POR MAYOR DE MATERIALES DE CONSTRUCCIÓN, ARTÍCULOS DE FERRETERÍA Y EQUIPO Y MATERIALES DE FONTANERÍA Y CALEFACCIÓN',
                'actividad_economica_rev3_secundaria' => 'VENTA AL POR MAYOR DE OTROS TIPOS DE MAQUINARIA Y EQUIPO',
                'numero_trabajadores' => '28',
            ]),
            'api.migo.pe/api/v1/ruc/representantes-legales' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'documento' => 'DNI',
                        'dni' => '48383654',
                        'nombre' => 'PEREZ VALVERDE VICTOR HUMBERTO',
                        'cargo' => 'GERENTE GENERAL',
                        'fecha' => '2024-08-22',
                    ],
                ],
            ]),
        ]);

        Livewire::test(CreateCompany::class)
            ->fillForm(['tax_id' => '20616851871'])
            ->callFormComponentAction('tax_id', 'lookupRuc', [
                'source' => 'migo',
                'admin_password' => 'password',
            ])
            ->assertHasNoFormErrors()
            ->assertSet('data.legal_name', 'FERROJAS CIPRI')
            ->assertSet('data.legal_entity_type', 'S.A.C.')
            ->assertSet('data.registry_status', 'ACTIVO')
            ->assertSet('data.tax_condition', 'HABIDO')
            ->assertSet('data.employee_count', 28)
            ->assertSet('data.primary_activity_number', '4663')
            ->assertSet('data.activity_number', ['4659'])
            ->assertSet(
                'data.activity_detail',
                "4663 — VENTA AL POR MAYOR DE MATERIALES DE CONSTRUCCIÓN, ARTÍCULOS DE FERRETERÍA Y EQUIPO Y MATERIALES DE FONTANERÍA Y CALEFACCIÓN (PRINCIPAL)\n".
                '4659 — VENTA AL POR MAYOR DE OTROS TIPOS DE MAQUINARIA Y EQUIPO (SECUNDARIA)',
            )
            ->assertSet(
                'data.ruc_representatives',
                fn (array $state): bool => array_values($state)[0]['numero_de_documento'] === '48383654',
            )
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('companies', [
            'tax_id' => '20616851871',
            'legal_name' => 'FERROJAS CIPRI S.A.C.',
            'employee_count' => 28,
            'primary_activity_number' => '4663',
            'activity_number' => '4659',
        ]);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.migo.pe/api/v1/ruc'
            && $request['token'] === 'migo-key-for-test'
            && $request['ruc'] === '20616851871');
        Http::assertSentCount(3);
    }
}

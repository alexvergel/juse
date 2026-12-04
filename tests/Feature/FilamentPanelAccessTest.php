<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FilamentPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_existing_super_admin_can_access_the_cotizacion_panel(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::query()->create([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]));

        $this->actingAs($user);

        $this->get('/cotizacion')->assertOk();
        $this->get('/cotizacion/usuarios/crear')->assertOk();
        $this->get('/cotizacion/empresas/crear')->assertOk();
        $this->get('/cotizacion/accesos-empresas/crear')->assertOk();
        $this->get('/cotizacion/productos/crear')->assertOk();
        $this->get('/cotizacion/productos-maestros/crear')->assertOk();
        $this->get('/cotizacion/reportes')->assertOk();
        $this->get('/cotizacion/company-clients')->assertNotFound();
        $this->get('/cotizacion/login')->assertNotFound();
        $this->get('/admin')->assertNotFound();
    }

    public function test_the_dashboard_keeps_the_selected_company_in_each_section_url(): void
    {
        $company = Company::query()->create([
            'legal_name' => 'Empresa de prueba',
        ]);
        $user = User::factory()->create();
        $user->assignRole(Role::query()->create([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]));

        $this->actingAs($user)
            ->get('/cotizacion?empresa='.$company->getKey())
            ->assertOk()
            ->assertSeeText('Empresa de prueba')
            ->assertSee('/cotizacion/clientes?empresa='.$company->getKey(), false)
            ->assertSee('/cotizacion/productos?empresa='.$company->getKey(), false)
            ->assertSee('/cotizacion/valorizaciones?empresa='.$company->getKey(), false)
            ->assertSee('/cotizacion/cotizaciones?empresa='.$company->getKey(), false)
            ->assertSee('/cotizacion/reportes?empresa='.$company->getKey(), false);
    }

    public function test_a_user_cannot_select_an_unassigned_company_from_the_dashboard(): void
    {
        $this->seed(AccessControlSeeder::class);
        $assignedCompany = Company::query()->create([
            'legal_name' => 'Empresa autorizada',
        ]);
        $unassignedCompany = Company::query()->create([
            'legal_name' => 'Empresa ajena',
        ]);
        $user = User::factory()->create();
        $role = Role::query()->where('name', 'ventas')->firstOrFail();

        CompanyMembership::query()->create([
            'company_id' => $assignedCompany->getKey(),
            'user_id' => $user->getKey(),
            'role_id' => $role->getKey(),
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/cotizacion?empresa='.$unassignedCompany->getKey())
            ->assertOk()
            ->assertSeeText('No encontramos una empresa disponible para esta selección.')
            ->assertSeeText('Empresa autorizada')
            ->assertDontSeeText('Empresa ajena');
    }

    public function test_a_logged_in_user_is_sent_to_the_cotizacion_workspace_from_home(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::query()->create([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]));

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('href="'.route('filament.cotizacion.pages.dashboard').'"', false);
    }

    public function test_an_authenticated_user_without_panel_access_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/cotizacion')
            ->assertForbidden();
    }
}

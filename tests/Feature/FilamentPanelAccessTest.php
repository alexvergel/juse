<?php

namespace Tests\Feature;

use App\Models\User;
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
        $this->get('/cotizacion/users/create')->assertOk();
        $this->get('/cotizacion/companies/create')->assertOk();
        $this->get('/cotizacion/master-products/create')->assertOk();
        $this->get('/cotizacion/reports')->assertOk();
        $this->get('/admin')->assertNotFound();
    }

    public function test_an_authenticated_user_without_panel_access_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/cotizacion')
            ->assertForbidden();
    }
}

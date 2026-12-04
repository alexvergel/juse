<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FilamentPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_existing_super_admin_can_access_the_admin_panel(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::query()->create([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]));

        $this->actingAs($user);

        $this->get('/admin')->assertOk();
        $this->get('/admin/users/create')->assertOk();
        $this->get('/admin/companies/create')->assertOk();
        $this->get('/admin/master-products/create')->assertOk();
    }

    public function test_an_authenticated_user_without_panel_access_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }
}

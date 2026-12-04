<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_displays_the_orbit_portal_and_module_statuses(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('welcome')
            ->assertSeeText('ORBIT')
            ->assertSeeText('JUSE Consultoría Integral')
            ->assertSeeText('JUSE, en una')
            ->assertSeeText('Espacios de trabajo')
            ->assertSeeText('Cotización')
            ->assertSeeText('Administración')
            ->assertSeeText('Próximamente')
            ->assertSee('data-orbit-navigation')
            ->assertSee('data-orbit-loading-screen')
            ->assertSee(route('filament.cotizacion.auth.login'))
            ->assertSee(route('filament.administracion.auth.login'))
            ->assertSee('/cotizacion/iniciar-sesion')
            ->assertDontSeeText('Un punto de entrada.');

        $this->assertSame(7, substr_count($response->getContent(), 'Próximamente'));

        $this->get('/cotizacion')->assertRedirect('/cotizacion/iniciar-sesion');
        $this->get('/cotizacion/iniciar-sesion')
            ->assertOk()
            ->assertSeeText('ORBIT · Cotización');
    }

    public function test_logged_in_super_admin_gets_links_to_both_panels_from_the_homepage(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('href="'.route('filament.cotizacion.home').'"', false)
            ->assertSee('href="'.route('filament.administracion.home').'"', false)
            ->assertDontSee('filament.cotizacion.pages.dashboard');
    }
}

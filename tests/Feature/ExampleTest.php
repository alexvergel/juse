<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_displays_workspace_links_and_loading_feedback(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('welcome')
            ->assertSeeText('ORBIT')
            ->assertSeeText('JUSE Consultoría Integral')
            ->assertSeeText('Cotización')
            ->assertSeeText('Administración')
            ->assertSee('rel="icon" type="image/svg+xml"', false)
            ->assertSee(asset('images/orbit-mark.svg'), false)
            ->assertDontSee(asset('images/orbit-mark.svg').'#animado', false)
            ->assertSee('data-orbit-navigation')
            ->assertSee('data-orbit-loading-screen')
            ->assertSee(route('filament.cotizacion.auth.login'))
            ->assertSee(route('filament.administracion.auth.login'))
            ->assertSee('/cotizacion/iniciar-sesion')
            ->assertDontSee('orbit-intro', false)
            ->assertDontSeeText('Un punto de entrada.');

        $this->get('/cotizacion')->assertRedirect('/cotizacion/iniciar-sesion');
        $this->get('/cotizacion/iniciar-sesion')
            ->assertOk()
            ->assertSeeText('ORBIT · Cotización')
            ->assertSee(asset('images/orbit-mark.svg'), false)
            ->assertDontSee(asset('images/orbit-mark.svg').'#animado', false);

        $this->get('/administracion/iniciar-sesion')
            ->assertOk()
            ->assertSee(asset('images/orbit-mark.svg'), false)
            ->assertDontSee(asset('images/orbit-mark.svg').'#animado', false);
    }

    public function test_homepage_displays_the_vector_logo_and_official_orbit_meaning(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('viewBox="0 0 1254 1254"', false)
            ->assertSee('class="principal"', false)
            ->assertSee('class="secundario"', false)
            ->assertSee('animation: orbit-logo-rotacion var(--velocidad) linear infinite', false)
            ->assertSee('prefers-reduced-motion: reduce', false)
            ->assertSeeText('Operaciones, Reportes y Base Integral de Trabajo');
    }

    public function test_homepage_exposes_orbit_drag_without_a_pause_play_control(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-orbit-system', false)
            ->assertSee('data-orbit-tracks', false)
            ->assertSee('data-orbit-draggable', false)
            ->assertSee('draggable="false"', false)
            ->assertSee('data-orbit-starfield', false)
            ->assertSee('data-orbit-cursor', false)
            ->assertDontSee('data-orbit-cursor-network', false)
            ->assertSee('aria-describedby="orbit-interaction-help"', false)
            ->assertDontSee('data-orbit-motion-toggle', false)
            ->assertDontSee('orbit-intro', false)
            ->assertDontSee('orbit-system__name', false);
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

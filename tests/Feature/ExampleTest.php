<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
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
            ->assertSee('rel="icon"', false)
            ->assertSee('type="image/svg+xml"', false)
            ->assertSee(asset('images/orbit-v2-mark-light.svg'), false)
            ->assertSee(asset('images/orbit-v2-mark-dark.svg'), false)
            ->assertSee('media="(prefers-color-scheme: light)"', false)
            ->assertSee('media="(prefers-color-scheme: dark)"', false)
            ->assertSee('data-orbit-navigation')
            ->assertSee('data-orbit-loading-screen')
            ->assertSee('aria-label="Iniciar sesión en ORBIT"', false)
            ->assertSee(route('login'))
            ->assertDontSee(route('filament.cotizacion.auth.login'))
            ->assertDontSee(route('filament.administracion.auth.login'))
            ->assertSee('/iniciar-sesion')
            ->assertDontSee('orbit-intro', false)
            ->assertDontSeeText('Un punto de entrada.');

        $this->get('/iniciar-sesion')
            ->assertOk()
            ->assertSeeText('Iniciar sesión en ORBIT')
            ->assertSeeText('Ingresa tus credenciales para continuar.')
            ->assertSeeText('Tu espacio de trabajo se abrirá según tu rol.')
            ->assertSee('orbit-auth-page', false)
            ->assertSee('name="identity"', false)
            ->assertSee('name="password"', false)
            ->assertSee('placeholder=" "', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('aria-label="Mostrar contraseña"', false)
            ->assertSeeText('Usuario')
            ->assertSeeText('Contraseña')
            ->assertDontSeeText('Usuario o correo')
            ->assertDontSeeText('Acceso a tu cuenta');

        $this->get('/cotizacion')->assertRedirect('/cotizacion/iniciar-sesion');
        $this->get('/cotizacion/iniciar-sesion')->assertRedirectToRoute('login');
        $this->get('/administracion/iniciar-sesion')->assertRedirectToRoute('login');
    }

    public function test_homepage_displays_the_vector_logo_and_official_orbit_meaning(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-orbit-v2-mark', false)
            ->assertSee('data-orbit-v2-mark-light="'.asset('images/orbit-v2-mark-light.svg').'"', false)
            ->assertSee('data-orbit-v2-mark-dark="'.asset('images/orbit-v2-mark-dark.svg').'"', false)
            ->assertSeeText('Operaciones, Reportes y Base Integral de Trabajo');
    }

    public function test_orbit_v2_logo_assets_include_theme_colors_and_reduced_motion_fallback(): void
    {
        foreach ([
            'light' => ['ink' => '#304556', 'blue' => '#00A5E8'],
            'dark' => ['ink' => '#FFFFFF', 'blue' => '#00C9ED'],
        ] as $theme => $colors) {
            $svg = file_get_contents(public_path("images/orbit-v2-mark-{$theme}.svg"));

            $this->assertIsString($svg);
            $this->assertStringContainsString('<svg id="static"', $svg);
            $this->assertStringContainsString('<animate', $svg);
            $this->assertStringContainsString('.moving', $svg);
            $this->assertStringContainsString('.static', $svg);
            $this->assertStringContainsString('@media (prefers-reduced-motion:reduce)', $svg);
            $this->assertStringContainsString(
                ".ink { fill:{$colors['ink']}; } .blue { fill:{$colors['blue']}; }",
                $svg,
            );
        }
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
            ->assertSee('href="'.route('filament.cotizacion.resources.valorizaciones.index').'"', false)
            ->assertSee('href="'.route('filament.administracion.pages.administration-dashboard').'"', false)
            ->assertDontSee(route('registration.create'))
            ->assertDontSee(route('login'))
            ->assertDontSeeText('Solicitar acceso')
            ->assertDontSeeText('Iniciar sesión')
            ->assertDontSee('filament.cotizacion.pages.dashboard');
    }

    public function test_authenticated_users_are_redirected_from_login_and_registration_routes(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([
            ['get', '/iniciar-sesion'],
            ['post', '/iniciar-sesion'],
            ['get', '/registro'],
            ['post', '/registro'],
            ['get', '/registro/pendiente'],
        ] as [$method, $uri]) {
            $this->{$method}($uri)->assertRedirectToRoute('home');
        }
    }

    public function test_logged_in_user_only_sees_the_panel_allowed_by_their_membership_role(): void
    {
        $this->seed(AccessControlSeeder::class);
        $company = Company::query()->create([
            'legal_name' => 'Empresa de cotización',
        ]);
        $user = User::factory()->create();
        $role = Role::query()->where('name', 'ventas')->firstOrFail();

        CompanyMembership::query()->create([
            'company_id' => $company->getKey(),
            'user_id' => $user->getKey(),
            'role_id' => $role->getKey(),
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('href="'.route('filament.cotizacion.resources.valorizaciones.index').'"', false)
            ->assertDontSee('href="'.route('filament.administracion.pages.administration-dashboard').'"', false);
    }
}

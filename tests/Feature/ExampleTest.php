<?php

namespace Tests\Feature;

use App\Models\Company;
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
            ->assertSeeText('JUNOVA')
            ->assertSeeText('JUSE Consultoría Integral')
            ->assertSeeText('Cotización')
            ->assertSeeText('Administración')
            ->assertSeeText('Marketing')
            ->assertSeeText('Sistemas')
            ->assertSeeText('Solicitar acceso')
            ->assertSeeText('Iniciar sesión')
            ->assertSee('rel="icon"', false)
            ->assertSee('type="image/svg+xml"', false)
            ->assertSee(asset('images/junova-mark-light.svg'), false)
            ->assertSee(asset('images/junova-mark-dark.svg'), false)
            ->assertSee('media="(prefers-color-scheme: light)"', false)
            ->assertSee('media="(prefers-color-scheme: dark)"', false)
            ->assertSee('data-orbit-navigation')
            ->assertSee('data-orbit-loading-screen')
            ->assertSee('aria-label="Iniciar sesión en JUNOVA"', false)
            ->assertSee(route('registration.create'))
            ->assertSee(route('login'))
            ->assertDontSee(route('logout'))
            ->assertDontSeeText('Cerrar sesión')
            ->assertDontSee(route('filament.cotizacion.auth.login'))
            ->assertDontSee(route('filament.administracion.auth.login'))
            ->assertSee('/iniciar-sesion')
            ->assertDontSee('orbit-intro', false)
            ->assertDontSeeText('Un punto de entrada.');

        $this->get('/iniciar-sesion')
            ->assertOk()
            ->assertSee('junova-header', false)
            ->assertSee('data-glow-cursor', false)
            ->assertSee('data-glow-cursor-canvas', false)
            ->assertSee(route('registration.create'), false)
            ->assertSee(route('login'), false)
            ->assertSee('data-theme-toggle', false)
            ->assertSeeText('Iniciar sesión en JUNOVA')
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
        $this->get('/marketing/iniciar-sesion')->assertRedirectToRoute('login');
        $this->get('/sistemas/iniciar-sesion')->assertRedirectToRoute('login');
    }

    public function test_homepage_displays_the_junova_logo(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-junova-mark', false)
            ->assertSee('data-junova-mark-light="'.asset('images/junova-mark-light.svg').'"', false)
            ->assertSee('data-junova-mark-dark="'.asset('images/junova-mark-dark.svg').'"', false);
    }

    public function test_junova_logo_assets_include_the_supplied_theme_colors_and_mark(): void
    {
        foreach ([
            'light' => ['ink' => '#334A57', 'blue' => '#00AEDA'],
            'dark' => ['ink' => '#FFFFFF', 'blue' => '#43D4F5'],
        ] as $theme => $colors) {
            $svg = file_get_contents(public_path("images/junova-mark-{$theme}.svg"));

            $this->assertIsString($svg);
            $this->assertStringContainsString('viewBox="0 0 233 233"', $svg);
            $this->assertStringContainsString('role="img" aria-label="JUNOVA"', $svg);
            $this->assertStringContainsString('fill="'.$colors['ink'].'"', $svg);
            $this->assertStringContainsString('fill="'.$colors['blue'].'"', $svg);
            $this->assertStringContainsString('M6.8 217.5V165Q6.8 155 17 147.8L56 120.5V178.4', $svg);
            $this->assertStringContainsString('M72.3 160.5V95l38.3-22.5v88Z', $svg);
        }
    }

    public function test_homepage_keeps_panel_art_without_the_legacy_chroma_grid(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('junova-grid-background', false)
            ->assertSee('junova-workspace-grid', false)
            ->assertSee('junova-pro', false)
            ->assertSee('junova-workspaces__heading', false)
            ->assertDontSee('data-chroma-grid', false)
            ->assertDontSee('data-chroma-card', false)
            ->assertSee('junova-header', false)
            ->assertSee('data-glow-cursor', false)
            ->assertSee('data-glow-cursor-canvas', false)
            ->assertDontSee('data-orbit-system', false)
            ->assertDontSee('data-orbit-tracks', false)
            ->assertDontSee('data-orbit-draggable', false)
            ->assertDontSee('orbit-planet', false)
            ->assertDontSee('data-orbit-starfield', false)
            ->assertDontSee('data-orbit-cursor', false)
            ->assertDontSee('orbit-interaction-help', false);
    }

    public function test_homepage_shows_an_empty_state_when_the_user_has_no_workspace_access(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSeeText('No hay espacios de trabajo disponibles para tu cuenta.')
            ->assertDontSee('junova-workspace-grid', false);
    }

    public function test_logged_in_super_admin_gets_links_to_all_panels_from_the_homepage(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('href="'.route('filament.cotizacion.resources.valorizaciones.index').'"', false)
            ->assertSee('href="'.route('filament.administracion.pages.administration-dashboard').'"', false)
            ->assertSee('href="'.route('filament.marketing.pages.marketing-dashboard').'"', false)
            ->assertSee('href="'.route('filament.sistemas.pages.systems-dashboard').'"', false)
            ->assertDontSee(route('registration.create'))
            ->assertDontSee(route('login'))
            ->assertDontSeeText('Solicitar acceso')
            ->assertDontSeeText('Iniciar sesión')
            ->assertDontSee('filament.cotizacion.pages.dashboard');
    }

    public function test_user_with_only_marketing_access_sees_its_workspace(): void
    {
        $this->seed(AccessControlSeeder::class);
        $role = Role::query()->create([
            'name' => 'marketing',
            'guard_name' => 'web',
            'panel_ids' => ['marketing'],
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('href="'.route('filament.marketing.pages.marketing-dashboard').'"', false)
            ->assertSeeText('Marketing')
            ->assertDontSeeText('Sistemas')
            ->assertDontSeeText('Cotización')
            ->assertDontSeeText('Administración')
            ->assertDontSeeText('No hay espacios de trabajo disponibles');
    }

    public function test_user_with_only_systems_access_sees_its_workspace(): void
    {
        $this->seed(AccessControlSeeder::class);
        $role = Role::query()->create([
            'name' => 'sistemas',
            'guard_name' => 'web',
            'panel_ids' => ['sistemas'],
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('href="'.route('filament.sistemas.pages.systems-dashboard').'"', false)
            ->assertSeeText('Sistemas')
            ->assertDontSeeText('Marketing')
            ->assertDontSeeText('Cotización')
            ->assertDontSeeText('Administración')
            ->assertDontSeeText('No hay espacios de trabajo disponibles');
    }

    public function test_logged_in_user_sees_logout_next_to_the_theme_toggle_on_the_homepage(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Cerrar sesión')
            ->assertSee('data-theme-toggle', false)
            ->assertSee('name="_token"', false);
    }

    public function test_authenticated_user_can_log_out_from_the_homepage(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirectToRoute('home');

        $this->assertGuest();

        $this->get('/')
            ->assertOk()
            ->assertDontSeeText('Cerrar sesión')
            ->assertSeeText('Iniciar sesión');
    }

    public function test_guest_cannot_use_the_logout_endpoint(): void
    {
        $this->post(route('logout'))
            ->assertRedirectToRoute('login');

        $this->assertGuest();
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

        $user->assignRole($role);
        $role->area->companies()->attach($company);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('href="'.route('filament.cotizacion.resources.valorizaciones.index').'"', false)
            ->assertDontSee('href="'.route('filament.administracion.pages.administration-dashboard').'"', false);
    }

    public function test_selected_workspace_takes_priority_and_last_visit_is_remembered(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create(['password' => 'secure-password']);
        $user->assignRole('super_admin');
        $credentials = ['identity' => $user->email, 'password' => 'secure-password'];
        $this->get('/')->assertSee(route('login', ['espacio' => 'cotizacion']));
        $this->get('/iniciar-sesion?espacio=cotizacion')->assertSee('name="espacio" value="cotizacion"', false);
        $this->post('/iniciar-sesion', $credentials + ['espacio' => 'cotizacion'])
            ->assertRedirectToRoute('filament.cotizacion.resources.valorizaciones.index');
        $this->get(route('filament.cotizacion.resources.valorizaciones.index'))->assertOk();
        $this->get('/')->assertSeeText('Último acceso');
        $this->post(route('logout'));
        $this->post('/iniciar-sesion', $credentials)
            ->assertRedirectToRoute('filament.cotizacion.resources.valorizaciones.index');
    }

    public function test_inaccessible_workspace_falls_back_to_authorized_panel(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create(['password' => 'secure-password']);
        $user->assignRole('catalog_manager');
        $this->post('/iniciar-sesion', [
            'identity' => $user->email,
            'password' => 'secure-password',
            'espacio' => 'sistemas',
        ])->assertRedirectToRoute('filament.administracion.pages.administration-dashboard');
    }
}

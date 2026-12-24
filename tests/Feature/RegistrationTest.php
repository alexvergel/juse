<?php

namespace Tests\Feature;

use App\Filament\Auth\Login as LoginPage;
use App\Models\Area;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Filament\Notifications\Livewire\DatabaseNotifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_links_to_employee_registration(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeText('Solicitar acceso');
    }

    public function test_registration_page_shows_identity_fields_and_fixed_email_domain(): void
    {
        $this->get('/registro')
            ->assertOk()
            ->assertSee('junova-header', false)
            ->assertSee('data-glow-cursor', false)
            ->assertSee('data-glow-cursor-canvas', false)
            ->assertSee(route('registration.create'), false)
            ->assertSee(route('login'), false)
            ->assertSee('data-theme-toggle', false)
            ->assertSeeText('Solicita tu acceso a JUNOVA')
            ->assertSeeText('Completa tus datos. Un administrador revisará tu solicitud y asignará tu rol.')
            ->assertDontSeeText('Datos del trabajador')
            ->assertDontSeeText('Completa la información que se mostrará en el sistema.')
            ->assertSeeText('Nombres completos')
            ->assertSeeText('Apellido paterno')
            ->assertSeeText('Apellido materno')
            ->assertSee('placeholder="Ej. Juan Luis"', false)
            ->assertSee('placeholder="Ej. Quispe"', false)
            ->assertSee('placeholder="Ej. Mamani"', false)
            ->assertSee('placeholder="Ej. juanquma"', false)
            ->assertSee('placeholder="Mínimo 8 caracteres"', false)
            ->assertSee('placeholder="Repite tu contraseña"', false)
            ->assertSee('data-registration-email-domain', false)
            ->assertSeeText('@juseci.com')
            ->assertSee('<output', false)
            ->assertDontSeeText('Dominio fijo:')
            ->assertSeeText('La disponibilidad se valida al enviar.')
            ->assertSeeText('8 letras, sin números.')
            ->assertSeeText('Usuarios recomendados')
            ->assertSee('pattern="[a-z]{8}"', false)
            ->assertDontSee('aria-readonly="true"', false)
            ->assertDontSeeText('Generamos 5 opciones con tus datos.')
            ->assertSee(route('login'), false)
            ->assertDontSeeText('Qué sucede después');
    }

    public function test_registration_confirmation_is_a_modal_and_explains_that_approval_is_required(): void
    {
        $this->withSession(['registration_email' => 'alexverg@juseci.com'])
            ->get('/registro/pendiente')
            ->assertOk()
            ->assertSee('role="alertdialog"', false)
            ->assertSeeText('Solicitud enviada')
            ->assertSeeText('Espera a que un administrador active tu usuario')
            ->assertSeeText('alexverg@juseci.com')
            ->assertSeeText('Volver a JUNOVA');
    }

    public function test_registration_creates_a_pending_user_and_notifies_super_admins(): void
    {
        $this->seed(AccessControlSeeder::class);
        $administrator = User::factory()->create();
        $administrator->assignRole('super_admin');
        config(['queue.default' => 'database']);

        $response = $this->post('/registro', [
            'first_names' => 'Alex Jhair',
            'paternal_surname' => 'Vergel',
            'maternal_surname' => 'Rebaza',
            'username' => 'alexjhai',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'email' => 'attacker@example.test',
            'is_approved' => true,
            'roles' => ['super_admin'],
        ]);

        $response->assertRedirectToRoute('registration.pending')
            ->assertSessionHas('registration_email', 'alexjhai@juseci.com');
        $this->assertGuest();

        $user = User::query()->where('username', 'alexjhai')->firstOrFail();

        $this->assertSame('Alex Jhair Vergel', $user->name);
        $this->assertFalse(Schema::hasColumn('users', 'name'));
        $this->assertSame('Alex Jhair', $user->first_names);
        $this->assertSame('Vergel', $user->paternal_surname);
        $this->assertSame('Rebaza', $user->maternal_surname);
        $this->assertSame('alexjhai@juseci.com', $user->email);
        $this->assertFalse($user->is_approved);
        $this->assertFalse($user->hasRole('super_admin'));

        $notification = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $administrator->getKey())
            ->firstOrFail();
        $notificationData = json_decode($notification->data, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Nueva solicitud de acceso', $notificationData['title']);
        $this->assertSame(
            route('filament.administracion.resources.empleados.aprobaciones'),
            $notificationData['actions'][0]['url'],
        );
        $this->assertDatabaseCount('jobs', 0);

        $this->actingAs($administrator);
        Filament::setCurrentPanel('administracion');
        Livewire::test(DatabaseNotifications::class)
            ->set('isOpen', true)
            ->assertSeeText('Nueva solicitud de acceso')
            ->assertSeeText('Alex Jhair Vergel')
            ->call('removeNotification', $notification->id);

        $this->assertDatabaseMissing('notifications', [
            'id' => $notification->id,
        ]);
    }

    public static function invalidUsernames(): array
    {
        return [
            'too short' => ['alexver'],
            'contains a number' => ['alexver1'],
        ];
    }

    public static function surnameFieldsWithSpaces(): array
    {
        return [
            'paternal surname' => [
                'paternal_surname',
                'Vergel Rebaza',
                'El apellido paterno debe escribirse sin espacios.',
            ],
            'maternal surname' => [
                'maternal_surname',
                'De la Cruz',
                'El apellido materno debe escribirse sin espacios.',
            ],
        ];
    }

    #[DataProvider('surnameFieldsWithSpaces')]
    public function test_registration_rejects_spaces_in_surname_fields(string $field, string $value, string $message): void
    {
        $payload = [
            'first_names' => 'Alex Jhair',
            'paternal_surname' => 'Vergel',
            'maternal_surname' => 'Rebaza',
            'username' => 'alexverg',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ];
        $payload[$field] = $value;

        $this->from('/registro')
            ->post('/registro', $payload)
            ->assertRedirect('/registro')
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseMissing('users', ['username' => 'alexverg']);
    }

    #[DataProvider('invalidUsernames')]
    public function test_registration_rejects_usernames_that_are_not_eight_letters(string $username): void
    {
        $response = $this->from('/registro')->post('/registro', [
            'first_names' => 'Alex',
            'paternal_surname' => 'Vergel',
            'username' => $username,
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ]);

        $response->assertRedirect('/registro')
            ->assertSessionHasErrors('username');
        $this->assertDatabaseMissing('users', ['username' => $username]);
    }

    public function test_registration_rejects_a_username_that_is_already_in_use(): void
    {
        $existingUser = User::factory()->create(['username' => 'alexverg']);

        $this->from('/registro')->post('/registro', [
            'first_names' => 'Alex',
            'paternal_surname' => 'Vergel',
            'username' => 'alexverg',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])
            ->assertRedirect('/registro')
            ->assertSessionHasErrors([
                'username' => 'Ese usuario ya está ocupado. Prueba con otro usuario.',
            ]);

        $this->assertModelExists($existingUser);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_pending_user_sees_an_activation_notice_when_attempting_to_log_in(): void
    {
        User::factory()->create([
            'username' => 'alexverg',
            'email' => 'alexverg@juseci.com',
            'is_approved' => false,
            'password' => 'secure-password',
        ]);

        $this->from('/iniciar-sesion')
            ->post('/iniciar-sesion', [
                'identity' => 'alexverg',
                'password' => 'secure-password',
            ])
            ->assertRedirect('/iniciar-sesion')
            ->assertSessionHasErrors([
                'auth' => 'Tu solicitud está pendiente. Espera a que un administrador active tu usuario.',
            ]);

        $this->assertGuest();
    }

    public function test_panel_login_page_redirects_to_the_central_login(): void
    {
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(LoginPage::class)
            ->assertRedirect(route('login'));
    }

    public function test_approved_user_can_log_in_with_a_username(): void
    {
        $user = $this->createApprovedSalesUser();

        $this->post('/iniciar-sesion', [
            'identity' => 'ALEXVERG',
            'password' => 'secure-password',
        ])
            ->assertRedirectToRoute('filament.cotizacion.resources.valorizaciones.index');

        $this->assertAuthenticatedAs($user);
    }

    public function test_approved_user_can_log_in_with_an_email_address(): void
    {
        $user = $this->createApprovedSalesUser();

        $this->post('/iniciar-sesion', [
            'identity' => 'alexverg@juseci.com',
            'password' => 'secure-password',
        ])
            ->assertRedirectToRoute('filament.cotizacion.resources.valorizaciones.index');

        $this->assertAuthenticatedAs($user);
    }

    public function test_central_login_sends_an_approved_user_to_the_panel_allowed_by_their_role(): void
    {
        $user = $this->createApprovedSalesUser();

        $this->post('/iniciar-sesion', [
            'identity' => 'alexverg',
            'password' => 'secure-password',
        ])
            ->assertRedirectToRoute('filament.cotizacion.resources.valorizaciones.index');

        $this->assertAuthenticatedAs($user);
    }

    public function test_central_login_explains_that_a_quotation_area_needs_an_assigned_company(): void
    {
        $this->seed(AccessControlSeeder::class);
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $role = Role::query()->create([
            'name' => 'cotizador_sin_empresa',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
            'panel_ids' => ['cotizacion'],
        ]);
        $role->givePermissionTo(Permission::findByName('valuations.view', 'web'));
        $user = User::factory()->create([
            'username' => 'alexverg',
            'email' => 'alexverg@juseci.com',
            'password' => 'secure-password',
        ]);
        $user->assignRole($role);

        $this->from('/iniciar-sesion')->post('/iniciar-sesion', [
            'identity' => 'alexverg@juseci.com',
            'password' => 'secure-password',
        ])
            ->assertRedirect('/iniciar-sesion')
            ->assertSessionHasErrors([
                'auth' => 'Tu rol tiene acceso al panel Cotización, pero no hay una función habilitada en una empresa asignada a tu área. Solicita al administrador que revise los permisos del rol y la asignación de empresas del área.',
            ]);

        $this->assertGuest();
    }

    public function test_central_login_enters_quotation_for_a_global_role_with_an_area_company_assignment(): void
    {
        $this->seed(AccessControlSeeder::class);
        $area = Area::query()->where('nombre', 'Cotización')->firstOrFail();
        $company = Company::query()->create(['legal_name' => 'Empresa asignada al área']);
        $area->companies()->attach($company);
        $role = Role::query()->create([
            'name' => 'cotizador_area_empresa',
            'guard_name' => 'web',
            'area_id' => $area->getKey(),
            'panel_ids' => ['cotizacion'],
        ]);
        $role->givePermissionTo(Permission::findByName('valuations.view', 'web'));
        $user = User::factory()->create([
            'username' => 'alexverg',
            'email' => 'alexverg@juseci.com',
            'password' => 'secure-password',
        ]);
        $user->assignRole($role);

        $this->post('/iniciar-sesion', [
            'identity' => 'alexverg',
            'password' => 'secure-password',
        ])
            ->assertRedirectToRoute('filament.cotizacion.resources.valorizaciones.index');

        $this->assertAuthenticatedAs($user);
        $this->get('/cotizacion/valorizaciones')->assertOk();
    }

    public function test_central_login_accepts_email_and_routes_an_administrator_to_the_admin_panel(): void
    {
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create([
            'username' => 'adminone',
            'email' => 'adminone@juseci.com',
            'password' => 'secure-password',
        ]);
        $user->assignRole('catalog_manager');

        $this->post('/iniciar-sesion', [
            'identity' => 'adminone@juseci.com',
            'password' => 'secure-password',
        ])
            ->assertRedirectToRoute('filament.administracion.pages.administration-dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public static function marketingAndSystemsPanelAccessCases(): array
    {
        return [
            'marketing' => [
                'marketing',
                'Marketing',
                'marketinguser',
                'filament.marketing.pages.marketing-dashboard',
            ],
            'systems' => [
                'sistemas',
                'Sistemas',
                'systemsuser',
                'filament.sistemas.pages.systems-dashboard',
            ],
        ];
    }

    #[DataProvider('marketingAndSystemsPanelAccessCases')]
    public function test_central_login_routes_marketing_and_systems_users_to_their_assigned_panel(
        string $panelId,
        string $areaName,
        string $username,
        string $routeName,
    ): void {
        $this->seed(AccessControlSeeder::class);

        $role = Role::query()->create([
            'name' => "{$panelId}_user",
            'guard_name' => 'web',
            'area_id' => Area::query()->where('nombre', $areaName)->firstOrFail()->getKey(),
            'panel_ids' => [$panelId],
        ]);
        $user = User::factory()->create([
            'username' => $username,
            'email' => "{$username}@juseci.com",
            'password' => 'secure-password',
        ]);
        $user->assignRole($role);

        $this->post('/iniciar-sesion', [
            'identity' => $username,
            'password' => 'secure-password',
        ])->assertRedirectToRoute($routeName);

        $this->assertAuthenticatedAs($user);
    }

    public function test_central_login_explains_pending_approval_without_authenticating_the_user(): void
    {
        $user = User::factory()->create([
            'username' => 'alexverg',
            'email' => 'alexverg@juseci.com',
            'is_approved' => false,
            'password' => 'secure-password',
        ]);

        $this->from('/iniciar-sesion')->post('/iniciar-sesion', [
            'identity' => 'alexverg',
            'password' => 'secure-password',
        ])
            ->assertRedirect('/iniciar-sesion')
            ->assertSessionHasErrors([
                'auth' => 'Tu solicitud está pendiente. Espera a que un administrador active tu usuario.',
            ]);

        $this->assertGuest();
    }

    public function test_central_login_rejects_an_approved_user_without_panel_access(): void
    {
        User::factory()->create([
            'username' => 'alexverg',
            'email' => 'alexverg@juseci.com',
            'password' => 'secure-password',
        ]);

        $this->from('/iniciar-sesion')->post('/iniciar-sesion', [
            'identity' => 'alexverg',
            'password' => 'secure-password',
        ])
            ->assertRedirect('/iniciar-sesion')
            ->assertSessionHasErrors([
                'auth' => 'Tu usuario no tiene un rol con acceso asignado. Solicita permisos a un administrador.',
            ]);

        $this->assertGuest();
    }

    public function test_central_login_rejects_an_incorrect_password(): void
    {
        User::factory()->create([
            'username' => 'alexverg',
            'email' => 'alexverg@juseci.com',
            'password' => 'secure-password',
        ]);

        $this->followingRedirects()
            ->from('/iniciar-sesion')
            ->post('/iniciar-sesion', [
                'identity' => 'alexverg',
                'password' => 'incorrect-password',
            ])
            ->assertOk()
            ->assertSeeText('El usuario o la contraseña no son correctos.')
            ->assertSee('id="auth-error"', false)
            ->assertDontSee('is-invalid', false);

        $this->assertGuest();
    }

    public function test_user_with_quotation_access_gets_a_clear_denial_from_administration(): void
    {
        $user = $this->createApprovedSalesUser();

        $this->actingAs($user)
            ->get('/administracion/clientes/crear')
            ->assertForbidden()
            ->assertSeeText('Acceso denegado')
            ->assertSeeText('Solicita a un administrador');
    }

    public function test_pending_user_cannot_access_an_authenticated_panel(): void
    {
        $user = User::factory()->create(['is_approved' => false]);

        $this->actingAs($user)
            ->get('/cotizacion')
            ->assertForbidden();
    }

    private function createApprovedSalesUser(): User
    {
        $this->seed(AccessControlSeeder::class);
        $company = Company::query()->create(['legal_name' => 'Empresa de prueba']);
        $role = Role::query()->where('name', 'ventas')->firstOrFail();
        $user = User::factory()->create([
            'username' => 'alexverg',
            'email' => 'alexverg@juseci.com',
            'password' => 'secure-password',
        ]);

        $user->assignRole($role);
        $role->area->companies()->attach($company);

        return $user;
    }
}

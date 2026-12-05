<?php

namespace Tests\Feature;

use App\Filament\Auth\Login as LoginPage;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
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
            ->assertSeeText('Nombres completos')
            ->assertSeeText('Apellido paterno')
            ->assertSeeText('Apellido materno')
            ->assertSeeText('@juseci.com')
            ->assertSee('placeholder="usuario@juseci.com"', false);
    }

    public function test_registration_creates_a_pending_user_and_notifies_super_admins(): void
    {
        $this->seed(AccessControlSeeder::class);
        $administrator = User::factory()->create();
        $administrator->assignRole('super_admin');

        $response = $this->post('/registro', [
            'first_names' => 'Alex',
            'paternal_surname' => 'Vergel',
            'maternal_surname' => '',
            'username' => 'alexverg',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'email' => 'attacker@example.test',
            'is_approved' => true,
            'roles' => ['super_admin'],
        ]);

        $response->assertRedirectToRoute('registration.pending');
        $this->assertGuest();

        $user = User::query()->where('username', 'alexverg')->firstOrFail();

        $this->assertSame('Alex Vergel', $user->name);
        $this->assertSame('Alex', $user->first_names);
        $this->assertSame('Vergel', $user->paternal_surname);
        $this->assertNull($user->maternal_surname);
        $this->assertSame('alexverg@juseci.com', $user->email);
        $this->assertFalse($user->is_approved);
        $this->assertFalse($user->hasRole('super_admin'));

        $notification = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $administrator->getKey())
            ->firstOrFail();
        $notificationData = json_decode($notification->data, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Nueva solicitud de acceso', $notificationData['title']);
    }

    public static function invalidUsernames(): array
    {
        return [
            'too short' => ['alexver'],
            'contains a number' => ['alexver1'],
        ];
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

    public function test_username_suggestions_skip_taken_names_and_return_eight_letters(): void
    {
        User::factory()->create(['username' => 'alexverg']);

        $response = $this->getJson('/registro/sugerencias?first_names=Alex&paternal_surname=Vergel');

        $usernames = $response->assertOk()
            ->assertJsonPath('usernames.0', 'aleverge')
            ->json('usernames');

        $this->assertCount(4, $usernames);
        $this->assertNotContains('alexverg', $usernames);

        foreach ($usernames as $suggestion) {
            $this->assertMatchesRegularExpression('/^[a-z]{8}$/', $suggestion);
        }
    }

    public function test_pending_user_sees_an_activation_notice_when_attempting_to_log_in(): void
    {
        $user = User::factory()->create([
            'username' => 'alexverg',
            'email' => 'alexverg@juseci.com',
            'is_approved' => false,
            'password' => 'secure-password',
        ]);

        Filament::setCurrentPanel('cotizacion');

        Livewire::test(LoginPage::class)
            ->fillForm([
                'email' => 'alexverg',
                'password' => 'secure-password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['email'])
            ->assertSeeText('Un administrador debe activar tu cuenta antes de que puedas ingresar.');

        $this->assertGuest();
    }

    public function test_approved_user_can_log_in_with_a_username(): void
    {
        $user = $this->createApprovedSalesUser();
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(LoginPage::class)
            ->fillForm([
                'email' => 'alexverg',
                'password' => 'secure-password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_approved_user_can_log_in_with_an_email_address(): void
    {
        $user = $this->createApprovedSalesUser();
        Filament::setCurrentPanel('cotizacion');

        Livewire::test(LoginPage::class)
            ->fillForm([
                'email' => 'alexverg@juseci.com',
                'password' => 'secure-password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($user);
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

        CompanyMembership::query()->create([
            'company_id' => $company->getKey(),
            'user_id' => $user->getKey(),
            'role_id' => $role->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }
}

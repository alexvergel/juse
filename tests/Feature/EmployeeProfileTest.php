<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_the_standalone_profile(): void
    {
        $this->get(route('profile.show'))
            ->assertRedirectToRoute('login');
    }

    public function test_authenticated_user_without_panel_access_can_view_their_profile(): void
    {
        $user = User::factory()->create([
            'first_names' => 'María Luz',
            'paternal_surname' => 'Quispe',
            'maternal_surname' => 'Rojas',
            'username' => 'empleada',
            'email' => 'maria@example.test',
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertViewIs('profile.show')
            ->assertSeeText('Mi perfil')
            ->assertSeeText('Personalización')
            ->assertSeeText('Datos de la cuenta')
            ->assertSeeText('María Luz')
            ->assertSeeText('Quispe')
            ->assertSeeText('Rojas')
            ->assertSeeText('empleada')
            ->assertSeeText('maria@example.test')
            ->assertSee('name="avatar"', false)
            ->assertDontSee('type="file"', false);
    }

    public function test_user_can_choose_a_gallery_avatar_without_changing_official_data(): void
    {
        Storage::fake('public');
        $user = User::factory()->create([
            'first_names' => 'María Luz',
            'paternal_surname' => 'Quispe',
            'maternal_surname' => 'Rojas',
            'username' => 'empleada',
            'email' => 'maria@example.test',
        ]);
        $previousAvatarPath = "employee-avatars/{$user->getKey()}/12345678-1234-1234-1234-123456789abc.webp";
        $user->update(['avatar_path' => $previousAvatarPath]);
        Storage::disk('public')->put($previousAvatarPath, 'old avatar');

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'nickname' => '  Luz   Quispe ',
                'avatar' => 'alien-zuzu',
            ])
            ->assertRedirectToRoute('profile.show')
            ->assertSessionHas('status', 'Perfil actualizado.');

        $user->refresh();

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'nickname' => 'Luz Quispe',
            'first_names' => 'María Luz',
            'paternal_surname' => 'Quispe',
            'maternal_surname' => 'Rojas',
            'username' => 'empleada',
            'email' => 'maria@example.test',
            'avatar_path' => 'images/avatars/alien-zuzu.svg',
        ]);
        Storage::disk('public')->assertMissing($previousAvatarPath);
        $this->assertSame('Luz Quispe', $user->getFilamentName());
        $this->assertSame(asset('images/avatars/alien-zuzu.svg'), $user->getFilamentAvatarUrl());
        $this->assertSame('#87A999', $user->getAvatarPaletteColor());
    }

    public function test_user_cannot_set_an_avatar_path_or_change_official_account_data(): void
    {
        $user = User::factory()->create([
            'first_names' => 'María Luz',
            'email' => 'maria@example.test',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'nickname' => 'Luz',
                'avatar_path' => 'employee-avatars/999/12345678-1234-1234-1234-123456789abc.webp',
                'first_names' => 'Otro nombre',
                'email' => 'otro@example.test',
            ])
            ->assertSessionHasErrors(['avatar_path', 'first_names', 'email']);

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'nickname' => null,
            'avatar_path' => null,
            'first_names' => 'María Luz',
            'email' => 'maria@example.test',
        ]);
    }

    public function test_saving_without_a_new_avatar_preserves_an_existing_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $avatarPath = "employee-avatars/{$user->getKey()}/12345678-1234-1234-1234-123456789abc.webp";
        $user->update(['avatar_path' => $avatarPath]);
        Storage::disk('public')->put($avatarPath, 'avatar');

        $this->actingAs($user)
            ->put(route('profile.update'), ['nickname' => 'Luz'])
            ->assertRedirectToRoute('profile.show')
            ->assertSessionHas('status', 'Perfil actualizado.');

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'nickname' => 'Luz',
            'avatar_path' => $avatarPath,
        ]);
        Storage::disk('public')->assertExists($avatarPath);
    }

    public function test_profile_rejects_an_avatar_image_upload(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'avatar' => UploadedFile::fake()->image('avatar.png', 120, 120),
            ])
            ->assertSessionHasErrors([
                'avatar' => 'Elige un avatar de la galería.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'avatar_path' => null,
        ]);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_profile_rejects_an_avatar_that_is_not_in_the_gallery(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'avatar' => '../../storage/avatar.svg',
            ])
            ->assertSessionHasErrors([
                'avatar' => 'El avatar seleccionado no está disponible. Elige otro de la galería.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'avatar_path' => null,
        ]);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_profile_rejects_the_removed_avatar_removal_flag(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'remove_avatar' => '1',
            ])
            ->assertSessionHasErrors([
                'remove_avatar' => 'Elige otro avatar de la galería para reemplazar el actual.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'avatar_path' => null,
        ]);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_profile_preview_uses_avatar_colors_without_tinting_the_page_background(): void
    {
        $user = User::factory()->create([
            'avatar_path' => 'images/avatars/alien-zuzu.svg',
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('data-avatar-preview-card', false)
            ->assertSee('data-has-avatar="true"', false)
            ->assertSee('--profile-avatar-color-primary: #87A999', false)
            ->assertSee('--profile-avatar-color-secondary: #668777', false)
            ->assertDontSee('--user-avatar-color', false)
            ->assertDontSee('El color del fondo', false);
    }

    public function test_profile_escapes_the_users_nickname(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), ['nickname' => '<script>alert(1)</script>'])
            ->assertRedirectToRoute('profile.show');

        $this->get(route('profile.show'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_all_workspace_profile_menu_links_open_the_standalone_profile(): void
    {
        $user = $this->signInAsSuperAdmin();
        $user->update(['avatar_path' => 'images/avatars/alien-zuzu.svg']);

        foreach ([
            '/administracion/areas',
            '/cotizacion/clientes',
            '/marketing',
            '/sistemas',
        ] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('#87A999', false)
                ->assertSee('#668777', false)
                ->assertDontSee('--user-avatar-color', false)
                ->assertSee('href="'.route('profile.show').'"', false);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('#87A999', false)
            ->assertSee('#668777', false)
            ->assertDontSee('--user-avatar-color', false);

        $this->get(route('profile.show'))
            ->assertOk()
            ->assertSee('#87A999', false)
            ->assertSee('#668777', false)
            ->assertDontSee('--user-avatar-color', false);
    }

    private function signInAsSuperAdmin(): User
    {
        $this->seed(AccessControlSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('super_admin');
        $this->actingAs($user);

        return $user;
    }
}

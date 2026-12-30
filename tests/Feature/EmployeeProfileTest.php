<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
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

        $profile = $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk();

        $profile
            ->assertViewIs('profile.show')
            ->assertSeeText('Mi perfil')
            ->assertSeeText('Personalización')
            ->assertSeeText('Datos de la cuenta')
            ->assertSee('data-profile-pass', false)
            ->assertSee('data-name="María Luz Quispe"', false)
            ->assertSee('data-username="empleada"', false)
            ->assertSee('data-mark="'.asset('images/junova-mark-dark.svg').'"', false)
            ->assertSeeText('Girar carnet')
            ->assertSeeText('María Luz')
            ->assertSeeText('Quispe')
            ->assertSeeText('Rojas')
            ->assertSeeText('empleada')
            ->assertSeeText('maria@example.test')
            ->assertSee('name="avatar"', false)
            ->assertSee('name="avatar_palette"', false)
            ->assertDontSee('type="file"', false);

        $this->assertSame(30, preg_match_all('/<input\b[^>]*\bname="avatar"[^>]*>/s', $profile->getContent()));
        $this->assertSame(24, preg_match_all('/<input\b[^>]*\bname="avatar_palette"[^>]*>/s', $profile->getContent()));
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
                'avatar' => 'zuzu-alien',
                'avatar_palette' => 'pistacho',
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
            'avatar_path' => 'images/avatars/aesthetic/zuzu-alien/pistacho.svg',
        ]);
        Storage::disk('public')->assertMissing($previousAvatarPath);
        $this->assertSame('Luz Quispe', $user->getFilamentName());
        $this->assertSame(asset('images/avatars/aesthetic/zuzu-alien/pistacho.svg'), $user->getFilamentAvatarUrl());
        $this->assertSame('#75CF57', $user->getAvatarPaletteColor());
        $this->assertSame('pistacho', $user->getAvatarOption()['palette_id']);
        $this->assertFileExists(public_path('images/avatars/aesthetic/zuzu-alien/pistacho.svg'));
        $this->get(route('profile.show'))
            ->assertOk()
            ->assertSee('data-profile-toast', false)
            ->assertSee('role="status"', false)
            ->assertSeeText('Perfil actualizado.')
            ->assertDontSee('junova-profile-alert--success', false)
            ->assertSee('data-avatar="'.asset('images/avatars/aesthetic/zuzu-alien/pistacho.svg').'"', false);
    }

    public function test_profile_uses_the_design_default_palette_when_none_is_submitted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), ['avatar' => 'zuzu-alien'])
            ->assertRedirectToRoute('profile.show');

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'avatar_path' => 'images/avatars/aesthetic/zuzu-alien/pistacho.svg',
        ]);
    }

    public function test_existing_single_file_avatar_paths_keep_their_image_and_palette(): void
    {
        $user = User::factory()->create([
            'avatar_path' => 'images/avatars/alien-zuzu.svg',
        ]);

        $this->assertSame(asset('images/avatars/alien-zuzu.svg'), $user->getFilamentAvatarUrl());
        $this->assertSame('#87A999', $user->getAvatarPaletteColor());
        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('src="'.asset('images/avatars/alien-zuzu.svg').'"', false);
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

    public function test_profile_rejects_a_palette_that_is_not_in_the_gallery(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'avatar' => 'zuzu-alien',
                'avatar_palette' => '../../storage/palette',
            ])
            ->assertSessionHasErrors([
                'avatar_palette' => 'La paleta seleccionada no está disponible. Elige otra.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'avatar_path' => null,
        ]);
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
            'avatar_path' => 'images/avatars/aesthetic/zuzu-alien/pistacho.svg',
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('data-avatar-preview-card', false)
            ->assertSee('data-has-avatar="true"', false)
            ->assertSee('--profile-avatar-color-primary: #75CF57', false)
            ->assertSee('--profile-avatar-color-secondary: #D8FABF', false)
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

    public static function workspaceProfilePaths(): array
    {
        return [
            'administracion' => ['/administracion/areas'],
            'cotizacion' => ['/cotizacion/clientes'],
            'marketing' => ['/marketing', 'filament.marketing.pages.marketing-dashboard'],
            'sistemas' => ['/sistemas'],
        ];
    }

    #[DataProvider('workspaceProfilePaths')]
    public function test_all_workspace_profile_menu_links_open_the_standalone_profile(string $path, ?string $destination = null): void
    {
        $user = $this->signInAsSuperAdmin();
        $user->update(['avatar_path' => 'images/avatars/aesthetic/zuzu-alien/pistacho.svg']);

        if ($destination !== null) {
            $this->get($path)->assertRedirectToRoute($destination);
            $path = route($destination);
        }

        $this->get($path)
            ->assertOk()
            ->assertSee('#75CF57', false)
            ->assertSee('#D8FABF', false)
            ->assertDontSee('--user-avatar-color', false)
            ->assertSee('href="'.route('profile.show').'"', false);
    }

    public function test_home_and_standalone_profile_show_the_personalized_avatar(): void
    {
        $user = $this->signInAsSuperAdmin();
        $user->update(['avatar_path' => 'images/avatars/aesthetic/zuzu-alien/pistacho.svg']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('#75CF57', false)
            ->assertSee('#D8FABF', false)
            ->assertSee('data-avatar-personalized', false)
            ->assertDontSee('--user-avatar-color', false);

        $this->get(route('profile.show'))
            ->assertOk()
            ->assertSee('#75CF57', false)
            ->assertSee('#D8FABF', false)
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

<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Filament\Notifications\Livewire\DatabaseNotifications;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDatabaseNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrative_record_changes_are_visible_and_removable_in_sidebar_notifications(): void
    {
        $this->seed(AccessControlSeeder::class);
        $administrator = User::factory()->create();
        $administrator->assignRole('super_admin');
        $otherUser = User::factory()->create();
        $this->actingAs($administrator);
        Filament::setCurrentPanel('administracion');
        config(['queue.default' => 'database']);

        $company = Company::query()->create([
            'legal_name' => 'Empresa de notificaciones',
            'tax_id' => '20123456789',
        ]);
        $company->update(['phone' => '999111222']);
        $company->delete();

        $notifications = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $administrator->getKey())
            ->get();

        $this->assertCount(3, $notifications);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $otherUser->getKey(),
        ]);

        Livewire::test(DatabaseNotifications::class)
            ->set('isOpen', true)
            ->assertSeeText('Empresa eliminada')
            ->call('removeNotification', $notifications->first()->id);

        $this->assertDatabaseMissing('notifications', [
            'id' => $notifications->first()->id,
        ]);
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_changes_outside_the_administration_panel_do_not_notify_super_admins(): void
    {
        $this->seed(AccessControlSeeder::class);
        $administrator = User::factory()->create();
        $administrator->assignRole('super_admin');
        $this->actingAs($administrator);
        Filament::setCurrentPanel('cotizacion');

        Company::query()->create(['legal_name' => 'Empresa de otro panel']);

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_role_only_edits_notify_super_admins(): void
    {
        $this->seed(AccessControlSeeder::class);
        $administrator = User::factory()->create();
        $administrator->assignRole('super_admin');
        $user = User::factory()->create([
            'username' => 'useredit',
            'email' => 'useredit@juseci.com',
        ]);
        $user->assignRole('catalog_manager');
        $superAdminRole = Role::query()->where('name', 'super_admin')->firstOrFail();
        $this->actingAs($administrator);
        Filament::setCurrentPanel('administracion');

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'first_names' => $user->first_names,
                'paternal_surname' => $user->paternal_surname,
                'username' => $user->username,
                'email' => $user->email,
                'roles' => [$superAdminRole->getKey()],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($user->fresh()->hasRole('super_admin'));
        $notificationTitles = DB::table('notifications')
            ->get()
            ->map(static fn (object $notification): string => json_decode(
                $notification->data,
                true,
                flags: JSON_THROW_ON_ERROR,
            )['title'])
            ->all();
        $this->assertSame([
            'Roles de usuario actualizados',
            'Roles de usuario actualizados',
        ], $notificationTitles);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $administrator->getKey(),
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $user->getKey(),
        ]);
    }
}

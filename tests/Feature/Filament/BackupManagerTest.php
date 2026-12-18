<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\BackupManager;
use App\Models\User;
use App\Services\BackupRunner;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class BackupManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_creates_a_backup_synchronously(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');
        $this->mock(BackupRunner::class)
            ->shouldReceive('run')
            ->once();

        Livewire::test(BackupManager::class)
            ->call('createBackup')
            ->assertNotified('Copia de base de datos creada');
    }

    public function test_backup_command_failure_is_reported(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');
        $this->mock(BackupRunner::class)
            ->shouldReceive('run')
            ->once()
            ->andThrow(new RuntimeException('mysqldump no disponible'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('mysqldump no disponible');

        Livewire::test(BackupManager::class)
            ->call('createBackup');
    }

    public function test_backup_source_only_includes_the_database_dump(): void
    {
        $this->assertSame([], config('backup.backup.source.files.include'));
        $this->assertSame(
            [config('database.default')],
            config('backup.backup.source.databases'),
        );
        $this->assertSame(
            'C:/xampp/mysql/mysql.sock',
            config('database.connections.mysql.dump.socket'),
        );
        $this->assertSame('America/Lima', config('app.timezone'));
    }

    public function test_super_admin_can_list_and_download_a_backup_from_the_configured_disk(): void
    {
        Storage::fake('local');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $archivePath = tempnam(sys_get_temp_dir(), 'juse-backup-');
        $this->assertNotFalse($archivePath);
        $archive = new ZipArchive;

        try {
            $this->assertNotSame(false, $archive->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE));
            $this->assertTrue($archive->addFromString('backup-content.txt', 'Backup content.'));
            $this->assertTrue($archive->close());

            $archiveContents = file_get_contents($archivePath);
            $this->assertIsString($archiveContents);

            $backupName = (string) config('backup.backup.name');
            $path = $backupName.'/backup.zip';
            $this->assertTrue(Storage::disk('local')->put($path, $archiveContents));
        } finally {
            unlink($archivePath);
        }

        $token = hash('sha256', 'local'."\0".$path);

        Livewire::test(BackupManager::class)
            ->assertSeeText('backup.zip')
            ->call('downloadBackup', $token)
            ->assertFileDownloaded('backup.zip');
    }

    public function test_super_admin_can_delete_a_backup_from_the_configured_disk(): void
    {
        Storage::fake('local');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        $backupName = (string) config('backup.backup.name');
        $path = $backupName.'/backup.zip';
        Storage::disk('local')->put($path, 'Backup content.');
        $token = hash('sha256', 'local'."\0".$path);

        Livewire::test(BackupManager::class)
            ->assertSeeText('Eliminar')
            ->call('deleteBackup', $token)
            ->assertNotified('Copia eliminada');

        Storage::disk('local')->assertMissing($path);
    }

    public function test_non_super_admin_cannot_delete_a_backup(): void
    {
        Storage::fake('local');
        $this->seed(AccessControlSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('catalog_manager');
        $this->actingAs($user);
        Filament::setCurrentPanel('administracion');

        $backupName = (string) config('backup.backup.name');
        $path = $backupName.'/backup.zip';
        Storage::disk('local')->put($path, 'Backup content.');
        $token = hash('sha256', 'local'."\0".$path);

        Livewire::test(BackupManager::class)
            ->call('deleteBackup', $token)
            ->assertStatus(404);

        Storage::disk('local')->assertExists($path);
    }

    public function test_invalid_backup_tokens_are_not_downloadable(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(BackupManager::class)
            ->call('downloadBackup', str_repeat('0', 64))
            ->assertStatus(404);
    }

    public function test_invalid_backup_tokens_are_not_deletable(): void
    {
        Storage::fake('local');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(BackupManager::class)
            ->call('deleteBackup', str_repeat('0', 64))
            ->assertStatus(404);
    }

    public function test_empty_backup_list_is_readable_without_a_scroll_region(): void
    {
        Storage::fake('local');
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(BackupManager::class)
            ->assertSeeText('No hay copias de seguridad disponibles.')
            ->assertDontSee('aria-label="Tabla de copias de seguridad"', false)
            ->assertDontSee('Desliza la tabla horizontalmente', false);
    }
}

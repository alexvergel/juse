<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\BackupManager;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Console\QueuedCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class BackupManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_queues_backup_work_on_the_long_running_queue(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');
        Queue::fake([QueuedCommand::class]);

        Livewire::test(BackupManager::class)
            ->call('createBackup');

        Queue::assertPushed(
            QueuedCommand::class,
            fn (QueuedCommand $command): bool => $command->connection === 'backups'
                && $command->queue === 'backups'
                && $command->displayName() === 'backup:run',
        );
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

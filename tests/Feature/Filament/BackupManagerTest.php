<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\BackupManager;
use App\Jobs\RunBackupJob;
use App\Models\User;
use App\Services\BackupRunner;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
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

        Livewire::test(BackupManager::class)
            ->call('createBackup')
            ->assertNotified('No se pudo crear la copia de seguridad')
            ->assertDontSee('mysqldump no disponible');
    }

    public function test_backup_source_only_includes_the_database_dump(): void
    {
        $this->assertSame([], config('backup.backup.source.files.include'));
        $this->assertSame(
            [config('database.default')],
            config('backup.backup.source.databases'),
        );
        $this->assertSame('America/Lima', config('app.timezone'));
    }

    public function test_backup_uses_configured_tcp_host_and_port_even_with_a_legacy_socket(): void
    {
        Storage::fake('local');
        config(['database.connections.mysql' => [
            'database' => 'example',
            'username' => 'backup',
            'host' => 'localhost',
            'port' => 3307,
            'dump' => ['host' => '127.0.0.1', 'socket' => 'C:/xampp/mysql/mysql.sock'],
        ]]);

        Process::fake(function (PendingProcess $process) {
            if (PHP_OS_FAMILY === 'Windows') {
                $this->assertSame(getenv('SystemRoot', true), $process->environment['SystemRoot']);
            }

            $this->assertContains('--protocol=TCP', $process->command);
            $this->assertContains('--host=127.0.0.1', $process->command);
            $this->assertContains('--port=3307', $process->command);
            $this->assertStringNotContainsString('--socket=', implode(' ', $process->command));

            foreach ($process->command as $argument) {
                if (str_starts_with($argument, '--result-file=')) {
                    file_put_contents(substr($argument, strlen('--result-file=')), 'SELECT 1;');
                }
            }

            return Process::result();
        });

        $this->freezeTime();
        app(BackupRunner::class)->run();
        app(BackupRunner::class)->run();

        $files = Storage::disk('local')->allFiles();
        $this->assertCount(2, $files);
        foreach ($files as $file) {
            $zip = new ZipArchive;
            $this->assertTrue($zip->open(Storage::disk('local')->path($file)));
            $this->assertSame('SELECT 1;', $zip->getFromIndex(0));
            $zip->close();
        }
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

        Livewire::test(BackupManager::class, ['embedded' => true])
            ->assertSeeText('Copias disponibles (1)')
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

    public function test_backup_worker_processes_one_request_and_notifies_only_the_requester(): void
    {
        config(['queue.default' => 'database']);
        $requester = User::factory()->create();
        $this->mock(BackupRunner::class)->shouldReceive('run')->once();
        RunBackupJob::dispatch($requester->id);
        $this->assertDatabaseHas('jobs', ['queue' => 'backups']);
        $this->assertGreaterThan((new RunBackupJob)->timeout, config('queue.connections.backups.retry_after'));

        $this->artisan('queue:work', [
            'connection' => 'backups',
            '--queue' => 'backups',
            '--once' => true,
        ])->assertSuccessful();

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame('Copia de base de datos creada', $requester->notifications()->sole()->data['title']);
    }

    public function test_failed_backup_notifies_the_requester_without_exposing_the_exception(): void
    {
        $requester = User::factory()->create();
        (new RunBackupJob($requester->id))->failed(new RuntimeException('Error interno de mysqldump'));

        $data = $requester->notifications()->sole()->data;
        $this->assertSame('No se pudo crear la copia de seguridad', $data['title']);
        $this->assertStringNotContainsString('mysqldump', $data['body']);
    }

    public function test_super_admin_queues_backup_when_queue_is_async(): void
    {
        Queue::fake();
        config()->set('queue.default', 'redis');

        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');

        Livewire::test(BackupManager::class)
            ->call('createBackup')
            ->assertNotified('Copia de seguridad en cola');

        Queue::assertPushedOn(
            'backups',
            RunBackupJob::class,
            static fn (RunBackupJob $job): bool => $job->requestedByUserId === $admin->getKey()
                && $job->connection === 'backups'
                && $job->notifyOnCompletion === true,
        );
    }
}

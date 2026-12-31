<?php

namespace App\Filament\Pages;

use App\Jobs\RunBackupJob;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use RuntimeException;
use Spatie\Backup\BackupDestination\BackupDestination;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnexpectedValueException;

class BackupManager extends Page
{
    protected static ?string $slug = 'backups';

    protected static bool $shouldRegisterNavigation = false;

    #[Locked]
    public bool $embedded = false;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Copias de seguridad';

    protected static string|\UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Copias de seguridad';

    protected string $view = 'filament.pages.backup-manager';

    public function getView(): string
    {
        return $this->embedded ? 'filament.components.backup-controls' : parent::getView();
    }

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->hasRole('super_admin');
    }

    protected function getViewData(): array
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        $backups = [];
        $backupName = $this->backupName();

        foreach ($this->backupDiskNames() as $diskName) {
            $destination = $this->backupDestination($diskName, $backupName);

            foreach ($destination->backups() as $backup) {
                $path = $backup->path();

                $backups[] = [
                    'token' => $this->backupToken($diskName, $path),
                    'name' => basename($path),
                    'size' => $this->formatBytes((int) $backup->sizeInBytes()),
                    'created_at' => $backup->date()->copy()->setTimezone(config('app.timezone')),
                ];
            }
        }

        usort($backups, fn (array $first, array $second): int => $second['created_at'] <=> $first['created_at']);

        return [
            'backups' => $backups,
        ];
    }

    public function createBackup(): void
    {
        abort_unless(static::canAccess(), 403);

        if (config('queue.default') === 'sync') {
            try {
                RunBackupJob::dispatchSync(auth()->id(), false);
            } catch (RuntimeException $exception) {
                report($exception);

                Notification::make()
                    ->danger()
                    ->title('No se pudo crear la copia de seguridad')
                    ->body('Comprueba que MySQL esté activo y vuelve a intentarlo. Si el problema continúa, revisa el registro de Laravel.')
                    ->send();

                return;
            }

            Notification::make()
                ->success()
                ->title('Copia de base de datos creada')
                ->body('El archivo está disponible para descargar.')
                ->send();

            return;
        }

        RunBackupJob::dispatch(auth()->id(), true);

        Notification::make()
            ->info()
            ->title('Copia de seguridad en cola')
            ->body('Se procesará en segundo plano y recibirás una alerta al finalizar.')
            ->send();
    }

    public function downloadBackup(string $token): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        $backupName = $this->backupName();

        foreach ($this->backupDiskNames() as $diskName) {
            $destination = $this->backupDestination($diskName, $backupName);

            foreach ($destination->backups() as $backup) {
                $path = $backup->path();

                if (hash_equals($this->backupToken($diskName, $path), $token)) {
                    return Storage::disk($diskName)->download($path, basename($path));
                }
            }
        }

        abort(404);
    }

    public function deleteBackup(string $token): void
    {
        abort_unless(static::canAccess(), 403);

        $backupName = $this->backupName();

        foreach ($this->backupDiskNames() as $diskName) {
            $destination = $this->backupDestination($diskName, $backupName);

            foreach ($destination->backups() as $backup) {
                $path = $backup->path();

                if (! hash_equals($this->backupToken($diskName, $path), $token)) {
                    continue;
                }

                if (! Storage::disk($diskName)->delete($path)) {
                    throw new RuntimeException('No se pudo eliminar la copia de seguridad.');
                }

                Notification::make()
                    ->success()
                    ->title('Copia eliminada')
                    ->body('La copia de seguridad ya no está disponible.')
                    ->send();

                return;
            }
        }

        abort(404);
    }

    /**
     * @return list<string>
     */
    private function backupDiskNames(): array
    {
        $diskNames = config('backup.backup.destination.disks', []);

        if (! is_array($diskNames)) {
            throw new UnexpectedValueException('La configuración de destinos de copias de seguridad no es válida.');
        }

        if ($diskNames === []) {
            throw new UnexpectedValueException('Configura al menos un destino para las copias de seguridad.');
        }

        foreach ($diskNames as $diskName) {
            if (! is_string($diskName) || $diskName === '') {
                throw new UnexpectedValueException('La configuración de destinos de copias de seguridad no es válida.');
            }
        }

        return array_values($diskNames);
    }

    private function backupName(): string
    {
        $backupName = config('backup.backup.name');

        if (! is_string($backupName) || $backupName === '') {
            throw new UnexpectedValueException('Configura un nombre válido para las copias de seguridad.');
        }

        return $backupName;
    }

    private function backupDestination(string $diskName, string $backupName): BackupDestination
    {
        $destination = BackupDestination::create($diskName, $backupName);

        if (! $destination->isReachable()) {
            $connectionError = $destination->connectionError();

            if ($connectionError !== null) {
                throw $connectionError;
            }

            throw new RuntimeException("No se pudo acceder al destino de copias de seguridad [{$diskName}].");
        }

        return $destination;
    }

    private function backupToken(string $diskName, string $path): string
    {
        return hash('sha256', $diskName."\0".$path);
    }

    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision).' '.$units[$pow];
    }
}

<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\AdminNotificationService;
use App\Services\BackupRunner;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunBackupJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(
        public ?int $requestedByUserId = null,
        public bool $notifyOnCompletion = true,
    ) {
        if (in_array(config('queue.default'), ['database', 'redis'], true)) {
            $this->onConnection('backups');
        }

        $this->onQueue('backups');
    }

    public function handle(BackupRunner $backupRunner): void
    {
        $backupRunner->run();

        if ($this->notifyOnCompletion) {
            $this->notifyUser(
                Notification::make()
                    ->success()
                    ->title('Copia de base de datos creada')
                    ->body('La copia de seguridad se generó correctamente en segundo plano.')
            );
        }
    }

    public function failed(?Throwable $exception): void
    {
        if ($this->notifyOnCompletion) {
            $this->notifyUser(
                Notification::make()
                    ->danger()
                    ->title('No se pudo crear la copia de seguridad')
                    ->body('Comprueba que MySQL esté activo y vuelve a intentarlo. Si el problema continúa, revisa el registro de Laravel.')
            );
        }
    }

    private function notifyUser(Notification $notification): void
    {
        if (! $this->requestedByUserId) {
            return;
        }

        try {
            $user = User::query()->find($this->requestedByUserId);

            if (! $user) {
                return;
            }

            app(AdminNotificationService::class)->sendToDatabaseImmediately(collect([$user]), $notification);
        } catch (Throwable $exception) {
            // Un fallo del aviso no debe invalidar una copia ya creada.
            report($exception);
        }
    }
}

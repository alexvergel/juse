<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Backup\BackupDestination\BackupDestination;
use Throwable;

class WorkspaceHealth
{
    public function check(bool $includeBackups): array
    {
        $results = [];
        try {
            DB::selectOne('select 1');
            $results['Base de datos'] = 'Conectada';
        } catch (Throwable) {
            $results['Base de datos'] = 'Sin conexión';
        }

        try {
            $key = 'workspace-health:'.Str::uuid();
            Cache::put($key, 'ok', 30);
            $results['Caché'] = Cache::pull($key) === 'ok' ? 'Operativa' : 'Sin respuesta';
        } catch (Throwable) {
            $results['Caché'] = 'No disponible';
        }
        if ($includeBackups) {
            foreach (config('backup.backup.destination.disks', []) as $disk) {
                $label = 'Última copia · '.$disk;
                try {
                    $destination = BackupDestination::create($disk, config('backup.backup.name'));
                    $results[$label] = $destination->isReachable()
                        ? ($destination->backups()->first()?->date()->format('d/m/Y H:i') ?? 'Sin copias')
                        : 'Sin conexión';
                } catch (Throwable) {
                    $results[$label] = 'No disponible';
                }
            }
        }

        return $results;
    }
}

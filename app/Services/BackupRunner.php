<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

class BackupRunner
{
    public function run(): void
    {
        $databaseConfiguration = config('database.connections.mysql');
        $databaseConfiguration = is_array($databaseConfiguration) ? $databaseConfiguration : [];
        $databaseName = $databaseConfiguration['database'] ?? null;
        $username = $databaseConfiguration['username'] ?? null;
        $password = $databaseConfiguration['password'] ?? '';
        $port = $databaseConfiguration['port'] ?? 3306;

        if (! is_string($databaseName) || trim($databaseName) === '') {
            throw new RuntimeException('No se pudo identificar la base de datos para la copia.');
        }

        if (! is_string($username) || trim($username) === '') {
            throw new RuntimeException('No se pudo identificar el usuario de la base de datos.');
        }

        $dumpBinary = 'C:\xampp\mysql\bin\mysqldump.exe';
        $dumpSocket = 'C:/xampp/mysql/mysql.sock';
        $credentialsPath = tempnam(sys_get_temp_dir(), 'juse-mysql-');
        $sqlPath = tempnam(sys_get_temp_dir(), 'juse-database-');
        $zipPath = tempnam(sys_get_temp_dir(), 'juse-backup-');

        if ($credentialsPath === false || $sqlPath === false || $zipPath === false) {
            throw new RuntimeException('No se pudo crear los archivos temporales para la copia.');
        }

        try {
            $credentials = "[client]\n"
                .'user="'.self::escapeIniValue($username)."\"\n"
                .'password="'.self::escapeIniValue((string) $password)."\"\n"
                .'port="'.self::escapeIniValue((string) $port)."\"\n"
                .'socket="'.self::escapeIniValue($dumpSocket)."\"\n";

            if (file_put_contents($credentialsPath, $credentials) === false) {
                throw new RuntimeException('No se pudo preparar la conexión de la copia.');
            }

            $process = new Process([
                $dumpBinary,
                '--defaults-extra-file='.$credentialsPath,
                '--socket='.$dumpSocket,
                '--single-transaction',
                '--skip-lock-tables',
                '--quick',
                '--result-file='.$sqlPath,
                $databaseName,
            ], base_path());
            $process->setTimeout(3600);
            $process->run();

            if (! $process->isSuccessful()) {
                $output = trim($process->getErrorOutput()."\n".$process->getOutput());

                throw new RuntimeException(
                    $output !== '' ? $output : 'No se pudo crear el volcado de la base de datos.',
                );
            }

            if (! is_file($sqlPath) || filesize($sqlPath) === 0) {
                throw new RuntimeException('El volcado de la base de datos está vacío.');
            }

            if (is_file($zipPath) && ! unlink($zipPath)) {
                throw new RuntimeException('No se pudo preparar el archivo ZIP temporal.');
            }

            $zip = new ZipArchive;
            $zipResult = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

            if ($zipResult !== true) {
                throw new RuntimeException("No se pudo crear el archivo ZIP ({$zipResult}).");
            }

            if (! $zip->addFile($sqlPath, 'db-dumps/mysql-'.$databaseName.'.sql')) {
                $zip->close();

                throw new RuntimeException('No se pudo añadir el volcado al archivo ZIP.');
            }

            if (! $zip->close()) {
                throw new RuntimeException('No se pudo cerrar el archivo ZIP.');
            }

            $zipContents = file_get_contents($zipPath);

            if ($zipContents === false || $zipContents === '') {
                throw new RuntimeException('No se pudo leer el archivo ZIP generado.');
            }

            $backupName = config('backup.backup.name');

            if (! is_string($backupName) || trim($backupName) === '') {
                throw new RuntimeException('No se pudo identificar el nombre de la copia.');
            }

            $backupPath = $backupName.'/'.now()->format('Y-m-d-H-i-s').'.zip';

            if (! Storage::disk('local')->put($backupPath, $zipContents)) {
                throw new RuntimeException('No se pudo guardar la copia en el almacenamiento local.');
            }
        } finally {
            foreach ([$credentialsPath, $sqlPath, $zipPath] as $temporaryPath) {
                if (is_file($temporaryPath) && ! unlink($temporaryPath)) {
                    throw new RuntimeException("No se pudo eliminar el archivo temporal {$temporaryPath}.");
                }
            }
        }
    }

    private static function escapeIniValue(string $value): string
    {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
    }
}

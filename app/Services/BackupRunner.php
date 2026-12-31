<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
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

        $dump = $databaseConfiguration['dump'] ?? [];
        $binaryPath = $dump['dump_binary_path'] ?? (PHP_OS_FAMILY === 'Windows' ? 'C:/xampp/mysql/bin' : '');
        $dumpBinary = ($binaryPath !== '' ? rtrim($binaryPath, '/\\').'/' : '')
            .(PHP_OS_FAMILY === 'Windows' ? 'mysqldump.exe' : 'mysqldump');
        $host = $dump['host'] ?? $databaseConfiguration['host'] ?? '127.0.0.1';
        $host = strcasecmp($host, 'localhost') === 0 ? '127.0.0.1' : $host;
        $credentialsPath = tempnam(sys_get_temp_dir(), 'juse-mysql-');
        $sqlPath = tempnam(sys_get_temp_dir(), 'juse-database-');
        $zipPath = tempnam(sys_get_temp_dir(), 'juse-backup-');

        if ($credentialsPath === false || $sqlPath === false || $zipPath === false) {
            throw new RuntimeException('No se pudo crear los archivos temporales para la copia.');
        }

        try {
            $credentials = "[client]\n"
                .'user="'.self::escapeIniValue($username)."\"\n"
                .'password="'.self::escapeIniValue((string) $password)."\"\n";

            if (file_put_contents($credentialsPath, $credentials) === false) {
                throw new RuntimeException('No se pudo preparar la conexión de la copia.');
            }

            $process = Process::path(base_path())->timeout(3600);

            // Web requests can omit SystemRoot from Symfony's child environment, breaking Winsock.
            if (PHP_OS_FAMILY === 'Windows' && ($systemRoot = getenv('SystemRoot', true))) {
                $process->env(['SystemRoot' => $systemRoot]);
            }

            $result = $process->run([
                $dumpBinary,
                '--defaults-extra-file='.$credentialsPath,
                '--protocol=TCP',
                '--host='.$host,
                '--port='.$port,
                '--single-transaction',
                '--skip-lock-tables',
                '--quick',
                '--result-file='.$sqlPath,
                $databaseName,
            ]);

            if ($result->failed()) {
                $output = trim($result->errorOutput()."\n".$result->output());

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

            $backupName = config('backup.backup.name');

            if (! is_string($backupName) || trim($backupName) === '') {
                throw new RuntimeException('No se pudo identificar el nombre de la copia.');
            }

            $backupPath = $backupName.'/'.now()->format('Y-m-d-H-i-s').'-'.bin2hex(random_bytes(4)).'.zip';

            $stream = fopen($zipPath, 'rb');
            if ($stream === false) {
                throw new RuntimeException('No se pudo leer el archivo ZIP generado.');
            }

            try {
                if (! Storage::disk('local')->put($backupPath, $stream)) {
                    throw new RuntimeException('No se pudo guardar la copia en el almacenamiento local.');
                }
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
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

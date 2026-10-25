<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DatabaseBackupService
{
    private function backupDirectory(): string
    {
        return 'D:\\DatabaseBackups';
    }

    /**
     * Create a database backup and return its filename.
     *
     * @throws Throwable
     */
    public function create(): string
    {
        $directory = $this->backupDirectory();
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        $attemptId = (string) Str::uuid();
        $destination = null;
        $filename = null;

        Log::info('Database backup requested.', [
            'attempt_id' => $attemptId,
            'user_id' => Auth::id(),
            'connection' => $connection,
            'database' => $database,
            'source' => app()->runningInConsole() ? 'console' : 'web',
        ]);

        try {
            if (!is_dir($directory) || !is_writable($directory)) {
                throw new RuntimeException(
                    'Backup directory does not exist or is not writable.'
                );
            }

            if (empty($database)) {
                throw new RuntimeException(
                    'No database name is configured for the active connection.'
                );
            }

            $executable = 'D:\\xampp\\mysql\\bin\\mysqldump.exe';

            if (!is_file($executable)) {
                throw new RuntimeException('mysqldump.exe was not found.');
            }

            $filename = sprintf(
                'database-backup-%s-%s.sql',
                now()->format('Ymd_His'),
                Str::lower(Str::random(8))
            );

            $destination = $directory . DIRECTORY_SEPARATOR . $filename;

            // Exclusive creation prevents overwriting an existing backup.
            $handle = @fopen($destination, 'x');

            if ($handle === false) {
                throw new RuntimeException(
                    'Could not safely create a new backup file.'
                );
            }

            fclose($handle);

            $config = config("database.connections.{$connection}");

            $arguments = [
                '--host=' . ($config['host'] ?? '127.0.0.1'),
                '--port=' . ($config['port'] ?? 3306),
                '--user=' . ($config['username'] ?? ''),
                '--single-transaction',
                '--quick',
                '--skip-lock-tables',
                '--result-file=' . $destination,
                $database,
            ];

            $environment = [];

            if (!empty($config['password'])) {
                // Never place the database password in command arguments.
                $environment['MYSQL_PWD'] = (string) $config['password'];
            }

            $result = Process::path(dirname($executable))
                ->timeout(300)
                ->env($environment)
                ->run(array_merge([$executable], $arguments));

            if (
                !$result->successful()
                || !is_file($destination)
                || filesize($destination) === 0
            ) {
                throw new RuntimeException(
                    'mysqldump failed. Exit code: ' . $result->exitCode()
                );
            }

            Log::info('Database backup completed.', [
                'attempt_id' => $attemptId,
                'user_id' => Auth::id(),
                'database' => $database,
                'filename' => $filename,
                'size' => filesize($destination),
            ]);

            return $filename;
        } catch (Throwable $exception) {
            // Remove an incomplete backup, but never follow a symbolic link.
            if (
                $destination !== null
                && is_file($destination)
                && !is_link($destination)
            ) {
                @unlink($destination);
            }

            Log::error('Database backup failed.', [
                'attempt_id' => $attemptId,
                'user_id' => Auth::id(),
                'database' => $database,
                'filename' => $filename,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}

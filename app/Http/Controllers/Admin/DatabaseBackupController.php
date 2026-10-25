<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use App\Services\DatabaseBackupService;
// use App\Services\DatabaseBackupService;

class DatabaseBackupController extends Controller
{
    private function backupDirectory(): string
    {
        return 'D:\\DatabaseBackups';
    }

    private function authorizeBackup(string $permission): void
    {
        abort_unless(
            Auth::user()?->can($permission),
            403,
            'You are not authorized to perform this action.'
        );
    }

    public function index()
    {
        $this->authorizeBackup('database-backup.view');

        $directory = $this->backupDirectory();
        $backups = [];

        if (is_dir($directory)) {
            foreach (glob($directory . DIRECTORY_SEPARATOR . '*.sql') ?: [] as $file) {
                if (!is_file($file) || is_link($file)) {
                    continue;
                }

                $size = filesize($file);
                $createdAt = filemtime($file);

                $backups[] = [
                    'name' => basename($file),
                    'size' => $size === false ? null : $size,
                    'created_at' => $createdAt === false ? null : $createdAt,
                ];
            }
        }

        usort(
            $backups,
            fn (array $a, array $b) =>
                ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0)
        );

        return view('admin.database-backups.index', compact('backups'));
    }
        
    public function create(DatabaseBackupService $backupService)
    {
        $this->authorizeBackup('database-backup.create');

        try {
            $filename = $backupService->create();

            return redirect()
                ->route('admin.database-backups.index')
                ->with(
                    'success',
                    "Database backup created successfully: {$filename}"
                );
        } catch (Throwable $exception) {
            return redirect()
                ->route('admin.database-backups.index')
                ->with(
                    'error',
                    'Backup failed. Check the Laravel log for details.'
                );
        }
    }

    // old controller not checked
    // public function create(DatabaseBackupService $backupService)
    // {
    //     $this->authorizeBackup('database-backup.create');

    //     try {
    //         $filename = $backupService->create();

    //         return redirect()
    //             ->route('admin.database-backups.index')
    //             ->with(
    //                 'success',
    //                 "Database backup created successfully: {$filename}"
    //             );
    //     } catch (Throwable $exception) {
    //         return redirect()
    //             ->route('admin.database-backups.index')
    //             ->with(
    //                 'error',
    //                 'Backup failed. Check the Laravel log for details.'
    //             );
    //     }
    // }


    // old create method

    // public function create()
    // {
    //     $this->authorizeBackup('database-backup.create');

    //     $directory = $this->backupDirectory();
    //     $connection = config('database.default');
    //     $database = config("database.connections.{$connection}.database");

    //     $attemptId = (string) Str::uuid();
    //     $destination = null;

    //     Log::info('Database backup requested.', [
    //         'attempt_id' => $attemptId,
    //         'user_id' => Auth::id(),
    //         'connection' => $connection,
    //         'database' => $database,
    //     ]);

    //     try {
    //         if (!is_dir($directory) || !is_writable($directory)) {
    //             throw new \RuntimeException(
    //                 'Backup directory does not exist or is not writable.'
    //             );
    //         }

    //         if (empty($database)) {
    //             throw new \RuntimeException(
    //                 'No database name is configured for the active connection.'
    //             );
    //         }

    //         $executable = 'D:\\xampp\\mysql\\bin\\mysqldump.exe';

    //         if (!is_file($executable)) {
    //             throw new \RuntimeException('mysqldump.exe was not found.');
    //         }

    //         $filename = sprintf(
    //             'database-backup-%s-%s.sql',
    //             now()->format('Ymd_His'),
    //             Str::lower(Str::random(8))
    //         );

    //         $destination = $directory . DIRECTORY_SEPARATOR . $filename;

    //         // Exclusive creation prevents overwriting an existing file.
    //         $handle = @fopen($destination, 'x');

    //         if ($handle === false) {
    //             throw new \RuntimeException(
    //                 'Could not safely create a new backup file.'
    //             );
    //         }

    //         fclose($handle);

    //         $config = config("database.connections.{$connection}");

    //         $arguments = [
    //             '--host=' . ($config['host'] ?? '127.0.0.1'),
    //             '--port=' . ($config['port'] ?? 3306),
    //             '--user=' . ($config['username'] ?? ''),
    //             '--single-transaction',
    //             '--quick',
    //             '--skip-lock-tables',
    //             '--result-file=' . $destination,
    //             $database,
    //         ];

    //         $environment = [];

    //         if (!empty($config['password'])) {
    //             // Password is not added to the command arguments or logs.
    //             $environment['MYSQL_PWD'] = (string) $config['password'];
    //         }

    //         $result = Process::path(dirname($executable))
    //             ->timeout(300)
    //             ->env($environment)
    //             ->run(array_merge([$executable], $arguments));

    //         if (
    //             !$result->successful()
    //             || !is_file($destination)
    //             || filesize($destination) === 0
    //         ) {
    //             throw new \RuntimeException(
    //                 'mysqldump failed. Exit code: ' . $result->exitCode()
    //             );
    //         }

    //         Log::info('Database backup completed.', [
    //             'attempt_id' => $attemptId,
    //             'user_id' => Auth::id(),
    //             'database' => $database,
    //             'filename' => $filename,
    //             'size' => filesize($destination),
    //         ]);

    //         return redirect()
    //             ->route('admin.database-backups.index')
    //             ->with('success', "Database backup created successfully: {$filename}");
    //     } catch (Throwable $exception) {
    //         // Remove an incomplete file if backup creation failed.
    //         if (
    //             $destination !== null
    //             && is_file($destination)
    //             && !is_link($destination)
    //         ) {
    //             @unlink($destination);
    //         }

    //         Log::error('Database backup failed.', [
    //             'attempt_id' => $attemptId,
    //             'user_id' => Auth::id(),
    //             'database' => $database,
    //             'error' => $exception->getMessage(),
    //         ]);

    //         return redirect()
    //             ->route('admin.database-backups.index')
    //             ->with('error', 'Backup failed. Check the Laravel log for details.');
    //     }
    // }

    public function download(string $filename): BinaryFileResponse
    {
        $this->authorizeBackup('database-backup.download');

        // Accept only a plain SQL filename, not a directory path.
        abort_unless(
            preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]*\.sql\z/', $filename) === 1,
            404
        );

        $directory = realpath($this->backupDirectory());

        abort_unless($directory !== false, 404);

        $candidate = $directory . DIRECTORY_SEPARATOR . $filename;

        abort_unless(!is_link($candidate), 404);

        $path = realpath($candidate);

        abort_unless(
            $path !== false
            && dirname($path) === $directory
            && is_file($path)
            && strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'sql',
            404
        );

        Log::info('Database backup download requested.', [
            'user_id' => Auth::id(),
            'filename' => $filename,
        ]);

        return response()->download($path, $filename);
    }
}
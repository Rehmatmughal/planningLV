<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class CreateDatabaseBackup extends Command
{
    protected $signature = 'database:backup';

    protected $description = 'Create a database backup in the configured backup directory';

    public function handle(DatabaseBackupService $backupService): int
    {
        try {
            $filename = $backupService->create();

            $this->info("Database backup created successfully: {$filename}");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error(
                'Database backup failed. Check storage/logs/laravel.log for details.'
            );

            return self::FAILURE;
        }
    }
}

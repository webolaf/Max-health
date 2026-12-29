<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupDatabase extends Command
{
    protected $signature = 'app:backup-database {--prune : Also delete backups older than the retention period}';

    protected $description = 'Create a compressed MySQL backup in storage/app/private/backups';

    public function handle(BackupService $backups): int
    {
        try {
            $name = $backups->create('scheduled');
        } catch (\Throwable $e) {
            report($e);
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }
        $this->info("Backup created: {$name}");
        if ($this->option('prune')) {
            $this->info('Old backups removed: '.$backups->prune());
        }

        return self::SUCCESS;
    }
}

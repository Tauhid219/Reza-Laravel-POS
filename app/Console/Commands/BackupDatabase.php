<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use RuntimeException;

class BackupDatabase extends Command
{
    protected $signature = 'pos:backup';

    protected $description = 'Save a compressed copy of the POS database';

    public function handle(BackupService $backups): int
    {
        try {
            $this->info('Saved '.$backups->create());

            return self::SUCCESS;
        } catch (RuntimeException $e) {
            report($e);
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}

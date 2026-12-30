<?php

namespace App\Services;

use Illuminate\Support\Collection;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/** Compressed MySQL dumps in storage/app/backups (never web-accessible). */
class BackupService
{
    private const PATTERN = '/^pos-\d{8}-\d{6}\.sql\.gz$/';

    public function directory(): string
    {
        return config('backup.path');
    }

    /** @return Collection<int, array{name: string, size: int, time: int}> newest first */
    public function all(): Collection
    {
        return collect(glob($this->directory().'/pos-*.sql.gz') ?: [])
            ->filter(fn ($f) => preg_match(self::PATTERN, basename($f)))
            ->map(fn ($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)])
            ->sortByDesc('name')->values();
    }

    public function path(string $name): ?string
    {
        $path = $this->directory().'/'.$name;

        return preg_match(self::PATTERN, $name) && is_file($path) ? $path : null;
    }

    public function create(): string
    {
        $db = config('database.connections.'.config('database.default'));
        if (! in_array($db['driver'], ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Backups are only available for MySQL / MariaDB.');
        }
        if (! is_dir($this->directory()) && ! mkdir($this->directory(), 0750, true)) {
            throw new RuntimeException('The backup folder could not be created.');
        }

        $name = 'pos-'.now()->format('Ymd-His').'.sql.gz';
        $partial = $this->directory().'/'.$name.'.part';
        $gz = gzopen($partial, 'wb6');

        try {
            // The password travels in the environment, so it never shows in the process list
            $process = new Process([
                $this->binary(), '--host='.$db['host'], '--port='.$db['port'], '--user='.$db['username'],
                '--single-transaction', '--routines', '--default-character-set=utf8mb4', $db['database'],
            ], null, ['MYSQL_PWD' => (string) $db['password']], null, 600);

            $tail = '';
            $process->run(function ($type, $chunk) use ($gz, &$tail) {
                if ($type === Process::OUT) {
                    gzwrite($gz, $chunk);
                    $tail = substr($tail.$chunk, -200);
                }
            });
            gzclose($gz);

            if (! $process->isSuccessful() || ! str_contains($tail, 'Dump completed')) {
                throw new RuntimeException('Backup failed: '.(trim($process->getErrorOutput()) ?: 'the dump is incomplete.'));
            }
            rename($partial, $this->directory().'/'.$name);
        } finally {
            if (is_file($partial)) {
                @unlink($partial);
            }
        }

        $this->all()->slice(max(1, (int) config('backup.keep')))->each(fn ($old) => unlink($this->directory().'/'.$old['name']));

        return $name;
    }

    private function binary(): string
    {
        $configured = config('backup.mysqldump');

        return $configured ?: (new ExecutableFinder)->find('mysqldump', null, ['C:\\xampp\\mysql\\bin', '/opt/lampp/bin'])
            ?? throw new RuntimeException('mysqldump was not found. Set MYSQLDUMP_PATH in .env.');
    }
}

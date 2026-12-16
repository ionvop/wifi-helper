<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

#[Signature('db:backup {--retention-days= : Number of days to keep backups} {--destination= : Directory to store backups}')]
#[Description('Back up the SQLite database and prune old backups')]
class BackupDatabase extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connection = config('database.default');
        $config = is_string($connection) ? config("database.connections.{$connection}") : null;

        if (! is_array($config) || ($config['driver'] ?? null) !== 'sqlite') {
            $this->error('Database backups are only supported for SQLite connections.');

            return self::FAILURE;
        }

        $database = $config['database'] ?? null;

        if (! is_string($database) || $database === '' || $database === ':memory:') {
            $this->error('The SQLite database path is not configured.');

            return self::FAILURE;
        }

        if (! is_file($database)) {
            $this->error("The SQLite database file does not exist: {$database}");

            return self::FAILURE;
        }

        $destination = $this->option('destination');
        $directory = is_string($destination) && trim($destination) !== ''
            ? $destination
            : storage_path('app/backups');

        File::ensureDirectoryExists($directory);

        $target = rtrim($directory, DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR
            .'backup-'.now()->format('Y-m-d-His').'.sqlite';

        if (! File::copy($database, $target)) {
            $this->error('The database backup could not be created.');

            return self::FAILURE;
        }

        $pruned = $this->prune($directory, $this->retentionDays());

        Log::info('Database backup created', [
            'path' => $target,
            'pruned' => $pruned,
        ]);

        $this->info("Database backup created at {$target}.");

        if ($pruned > 0) {
            $this->info("Pruned {$pruned} old backup(s).");
        }

        return self::SUCCESS;
    }

    /**
     * Resolve the backup retention period in days.
     */
    private function retentionDays(): int
    {
        $option = $this->option('retention-days');

        if (is_numeric($option)) {
            return max(0, (int) $option);
        }

        $configured = config('app.backup_retention_days', 7);

        return is_numeric($configured) ? max(0, (int) $configured) : 7;
    }

    /**
     * Delete backups older than the retention period.
     */
    private function prune(string $directory, int $retentionDays): int
    {
        $cutoff = now()->subDays($retentionDays)->getTimestamp();
        $pruned = 0;

        foreach (File::glob(rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'backup-*.sqlite') as $file) {
            if (File::lastModified($file) < $cutoff) {
                File::delete($file);
                $pruned++;
            }
        }

        return $pruned;
    }
}

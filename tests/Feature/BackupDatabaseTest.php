<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;

function withBackupDatabase(string $databasePath, callable $callback): void
{
    $originalDefault = config('database.default');

    config([
        'database.connections.backup_test' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
        ],
        'database.default' => 'backup_test',
    ]);

    try {
        $callback();
    } finally {
        config(['database.default' => $originalDefault]);
    }
}

test('the backup command creates a timestamped backup and prunes old backups', function () {
    $databasePath = sys_get_temp_dir().'/wifi-helper-backup-'.uniqid().'.sqlite';
    $destination = sys_get_temp_dir().'/wifi-helper-backups-'.uniqid();
    File::ensureDirectoryExists($destination);
    File::put($databasePath, 'sqlite-content');

    $oldBackup = $destination.'/backup-2020-01-01-000000.sqlite';
    File::put($oldBackup, 'old');
    touch($oldBackup, now()->subDays(10)->getTimestamp());

    try {
        withBackupDatabase($databasePath, function () use ($destination): void {
            $this->artisan('db:backup', [
                '--destination' => $destination,
                '--retention-days' => 7,
            ])->assertSuccessful();
        });

        $backups = File::glob($destination.'/backup-*.sqlite');

        expect($backups)->toHaveCount(1)
            ->and(File::get($backups[0]))->toBe('sqlite-content')
            ->and(File::exists($oldBackup))->toBeFalse();
    } finally {
        File::delete($databasePath);
        File::deleteDirectory($destination);
    }
});

test('the backup command fails for non sqlite connections', function () {
    $originalDefault = config('database.default');

    config([
        'database.connections.backup_mysql' => [
            'driver' => 'mysql',
            'database' => 'test',
        ],
        'database.default' => 'backup_mysql',
    ]);

    try {
        $this->artisan('db:backup')
            ->assertFailed()
            ->expectsOutput('Database backups are only supported for SQLite connections.');
    } finally {
        config(['database.default' => $originalDefault]);
    }
});

test('the backup command fails for an in-memory sqlite database', function () {
    $originalDefault = config('database.default');

    config([
        'database.connections.backup_memory' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ],
        'database.default' => 'backup_memory',
    ]);

    try {
        $this->artisan('db:backup')
            ->assertFailed()
            ->expectsOutput('The SQLite database path is not configured.');
    } finally {
        config(['database.default' => $originalDefault]);
    }
});

test('the backup command is scheduled daily', function () {
    $this->artisan('schedule:list')->assertSuccessful();

    $events = app(Schedule::class)->events();
    $event = collect($events)->first(
        fn ($event): bool => str_contains((string) $event->command, 'db:backup'),
    );

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 0 * * *')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->onOneServer)->toBeTrue();
});

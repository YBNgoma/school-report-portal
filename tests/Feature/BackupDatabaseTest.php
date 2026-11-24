<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class BackupDatabaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The command requires the pgsql connection, regardless of the
        // connection the rest of the test suite is running on. Since
        // Process is faked below, no real Postgres is contacted.
        config(['database.default' => 'pgsql']);
    }

    public function test_backup_runs_pg_dump_in_custom_format(): void
    {
        Process::fake(['*' => Process::result(exitCode: 0)]);

        $this->artisan('backup:database')->assertSuccessful();

        Process::assertRan(fn ($process) => $process->command[0] === 'pg_dump'
            && in_array('--format=custom', $process->command, true));
    }

    public function test_failed_dump_reports_an_error(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'connection refused', exitCode: 1)]);

        $this->artisan('backup:database')
            ->expectsOutputToContain('connection refused')
            ->assertFailed();
    }

    public function test_old_dumps_are_pruned_after_a_successful_backup(): void
    {
        Process::fake(['*' => Process::result(exitCode: 0)]);

        $directory = storage_path('app/backups');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($directory);

        $old = $directory.'/backup-old.dump';
        $recent = $directory.'/backup-recent.dump';
        \Illuminate\Support\Facades\File::put($old, 'old');
        \Illuminate\Support\Facades\File::put($recent, 'recent');
        touch($old, now()->subDays(40)->getTimestamp());

        $this->artisan('backup:database', ['--keep' => 14])->assertSuccessful();

        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($recent);

        \Illuminate\Support\Facades\File::delete($recent);
    }
}

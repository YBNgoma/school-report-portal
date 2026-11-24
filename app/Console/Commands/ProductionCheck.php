<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Sanity-check a deployment before it goes live.
 * Exits non-zero when any check fails, so it can gate a release.
 */
class ProductionCheck extends Command
{
    protected $signature = 'portal:production-check';

    protected $description = 'Verify the app is configured safely for production';

    /** @var list<array{0: string, 1: bool, 2: string}> */
    private array $results = [];

    public function handle(): int
    {
        $this->check('APP_ENV is production', config('app.env') === 'production', 'APP_ENV='.config('app.env'));
        $this->check('Debug mode is off', config('app.debug') === false, 'APP_DEBUG='.var_export(config('app.debug'), true));
        $this->check('Application key is set', filled(config('app.key')), 'Run: php artisan key:generate');
        $this->check(
            'APP_URL uses https',
            str_starts_with((string) config('app.url'), 'https://'),
            'APP_URL='.config('app.url'),
        );
        $this->check(
            'Session cookies are secure',
            (bool) config('session.secure'),
            'Set SESSION_SECURE_COOKIE=true',
        );

        $dbPassword = (string) config('database.connections.'.config('database.default').'.password');
        $this->check(
            'Database password is set and not a placeholder',
            $dbPassword !== '' && ! in_array(strtolower($dbPassword), ['change-me', 'password', 'secret'], true),
            'Set a strong DB_PASSWORD',
        );

        $this->check(
            'Queue worker connection is not sync',
            config('queue.default') !== 'sync',
            'QUEUE_CONNECTION='.config('queue.default'),
        );

        $this->check(
            'Mail is not written to the log',
            config('mail.default') !== 'log',
            'MAIL_MAILER='.config('mail.default'),
        );

        $this->check(
            'Compiled front-end assets exist',
            File::exists(public_path('build/manifest.json')),
            'Run: npm run build',
        );

        $this->check(
            'Storage directory is writable',
            File::isWritable(storage_path()),
            'Fix permissions on storage/',
        );

        try {
            $demoEmails = ['admin@example.com', 'teacher@example.com', 'guardian@example.com', 'student@example.com'];
            $demoUsers = User::whereIn('email', $demoEmails)->count();
            $adminCount = User::role(Roles::ADMIN)->count();
            $databaseReachable = true;
        } catch (\Throwable $e) {
            $databaseReachable = false;
            $demoUsers = 0;
            $adminCount = 0;
        }

        $this->check(
            'Database is reachable',
            $databaseReachable,
            'Check DB_* settings and that postgres is running',
        );

        if ($databaseReachable) {
            $this->check(
                'Demo accounts are not present',
                $demoUsers === 0,
                "{$demoUsers} demo account(s) found — delete them before go-live",
            );

            $this->check(
                'At least one administrator exists',
                $adminCount > 0,
                'Run: php artisan portal:create-admin',
            );
        }

        $failures = collect($this->results)->where(1, false)->count();

        $this->newLine();

        if ($failures > 0) {
            $this->error("{$failures} check(s) failed — do not go live yet.");

            return self::FAILURE;
        }

        $this->info('All production checks passed.');

        return self::SUCCESS;
    }

    private function check(string $label, bool $passes, string $hint): void
    {
        $this->results[] = [$label, $passes, $hint];

        if ($passes) {
            $this->line("  <fg=green>PASS</> {$label}");

            return;
        }

        $this->line("  <fg=red>FAIL</> {$label} <fg=gray>({$hint})</>");
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_create_admin_creates_an_administrator(): void
    {
        $this->artisan('portal:create-admin', [
            '--name' => 'Grace Banda',
            '--email' => 'grace@school.test',
            '--password' => 'strong-pass-1',
        ])->assertSuccessful();

        $user = User::where('email', 'grace@school.test')->sole();

        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue(password_verify('strong-pass-1', $user->password));
    }

    public function test_create_admin_rejects_a_short_password(): void
    {
        $this->artisan('portal:create-admin', [
            '--name' => 'Grace Banda',
            '--email' => 'grace@school.test',
            '--password' => 'short',
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'grace@school.test']);
    }

    public function test_create_admin_promotes_an_existing_user(): void
    {
        $user = User::factory()->create(['email' => 'old@school.test'])->assignRole('teacher');

        $this->artisan('portal:create-admin', [
            '--name' => 'Old User',
            '--email' => 'old@school.test',
            '--password' => 'strong-pass-1',
        ])->assertSuccessful();

        $this->assertTrue($user->fresh()->hasRole('admin'));
    }

    public function test_production_check_fails_in_local_like_environments(): void
    {
        $this->artisan('portal:production-check')
            ->expectsOutputToContain('check(s) failed')
            ->assertFailed();
    }

    public function test_production_check_passes_with_a_hardened_configuration(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'app.url' => 'https://reports.school.test',
            'session.secure' => true,
            'queue.default' => 'redis',
            'mail.default' => 'smtp',
            'database.default' => 'pgsql',
            'database.connections.pgsql.password' => 'a-strong-db-password',
        ]);

        $this->withBuiltAssets(function (): void {
            User::whereIn('email', ['admin@example.com', 'teacher@example.com', 'guardian@example.com', 'student@example.com'])
                ->delete();

            User::factory()->create()->assignRole('admin');

            $this->artisan('portal:production-check')
                ->expectsOutputToContain('All production checks passed')
                ->assertSuccessful();
        });
    }

    public function test_production_check_flags_remaining_demo_accounts(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'app.url' => 'https://reports.school.test',
            'session.secure' => true,
            'queue.default' => 'redis',
            'mail.default' => 'smtp',
            'database.connections.pgsql.password' => 'a-strong-db-password',
        ]);

        $this->withBuiltAssets(function (): void {
            $demoAdmin = User::where('email', 'admin@example.com')->first()
                ?? User::factory()->create(['email' => 'admin@example.com']);
            $demoAdmin->assignRole('admin');

            $this->artisan('portal:production-check')
                ->expectsOutputToContain('demo account')
                ->assertFailed();
        });
    }

    /**
     * Ensure a Vite manifest exists for the duration of the callback, then put
     * the real build output back exactly as it was (never delete it).
     */
    private function withBuiltAssets(callable $callback): void
    {
        $manifest = public_path('build/manifest.json');
        $directoryExisted = File::isDirectory(dirname($manifest));
        $existed = File::exists($manifest);
        $previous = $existed ? File::get($manifest) : null;

        File::ensureDirectoryExists(dirname($manifest));
        File::put($manifest, '{}');

        try {
            $callback();
        } finally {
            if ($existed) {
                File::put($manifest, $previous);
            } else {
                File::delete($manifest);

                if (! $directoryExisted) {
                    File::deleteDirectory(dirname($manifest));
                }
            }
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Bootstrap the first administrator, since demo seeding is skipped in production.
 */
class CreateAdmin extends Command
{
    protected $signature = 'portal:create-admin
        {--name= : Full name of the administrator}
        {--email= : Email address used to sign in}
        {--password= : Password (minimum 8 characters)}';

    protected $description = 'Create an administrator account (or promote an existing user)';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Full name');
        $email = $this->option('email') ?: $this->ask('Email address');
        $password = $this->option('password');

        if (! $password) {
            $password = $this->secret('Password (minimum 8 characters)');

            if ($this->input->isInteractive() && $this->secret('Confirm password') !== $password) {
                $this->error('Passwords do not match.');

                return self::FAILURE;
            }
        }

        $data = [
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();

        if ($existing) {
            if ($existing->hasRole(Roles::ADMIN)) {
                $this->warn("{$email} is already an administrator. Nothing to do.");

                return self::SUCCESS;
            }

            $existing->update(['name' => $name, 'password' => $password]);
            $existing->assignRole(Roles::ADMIN);
            AuditLog::record('user.admin_bootstrapped', "Promoted {$email} to admin via console");

            $this->info("Promoted existing user {$email} to administrator.");

            return self::SUCCESS;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => $password,
        ]);

        $user->assignRole(Roles::ADMIN);

        AuditLog::record('user.admin_bootstrapped', "Created administrator {$email} via console");

        $this->info("Administrator {$email} created. Sign in and change the password if needed.");

        return self::SUCCESS;
    }
}

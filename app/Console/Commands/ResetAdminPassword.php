<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** Recovery path for a locked-out Super Admin. Runs only on the server (command line), never from the website. */
class ResetAdminPassword extends Command
{
    protected $signature = 'admin:reset-password {email}';
    protected $description = 'Set a new temporary password for a Super Admin account and make sure it is active';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->where('role', Role::SuperAdmin->value)->first();
        if (! $user) {
            $this->error('No Super Admin has that email.');

            return self::FAILURE;
        }
        $password = Str::password(16);
        $user->update(['password' => $password, 'is_active' => true]);
        AuditLogger::log('auth.password_reset_cli', $user, null, null, null, $user);
        $this->info("New temporary password for {$user->email}: {$password}");
        $this->warn('Sign in, then change it from the Password link. This password is not stored anywhere else.');

        return self::SUCCESS;
    }
}

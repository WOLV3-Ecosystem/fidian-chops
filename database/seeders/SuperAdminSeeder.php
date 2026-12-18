<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Creates the first Super Admin from environment values. There is no default password and no public sign-up. */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPERADMIN_EMAIL');
        $password = env('SUPERADMIN_PASSWORD');

        if (! $email || ! $password || strlen($password) < 12) {
            $this->command?->warn('Super Admin not created: set SUPERADMIN_EMAIL and a SUPERADMIN_PASSWORD of at least 12 characters in .env, then run: php artisan db:seed --class=SuperAdminSeeder');

            return;
        }

        User::updateOrCreate(['email' => $email], [
            'name' => env('SUPERADMIN_NAME', 'Super Admin'), 'password' => $password,
            'role' => Role::SuperAdmin, 'branch_id' => null, 'is_active' => true,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Role::Cashier,
            'is_active' => true,
        ];
    }

    /** Super Admins are created with two-step sign-in already on (the app forces it); see withoutTwoFactor(). */
    public function superAdmin(): static
    {
        return $this->state(['role' => Role::SuperAdmin, 'branch_id' => null])->withTwoFactor();
    }

    public const TEST_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function withTwoFactor(): static
    {
        return $this->state(['two_factor_secret' => self::TEST_SECRET, 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => []]);
    }

    public function withoutTwoFactor(): static
    {
        return $this->state(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null]);
    }

    public function role(Role $role, Branch $branch): static
    {
        return $this->state(['role' => $role, 'branch_id' => $branch->id]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}

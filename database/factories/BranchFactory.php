<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Branch> */
class BranchFactory extends Factory
{
    public function definition(): array
    {
        $n = fake()->unique()->city();
        return [
            'slug' => str($n)->slug()->toString(),
            'name' => $n.' Branch, Jos',
            'short_name' => $n,
            'address' => fake()->streetAddress(),
            'phone' => '+234 800 000 0000',
            'whatsapp' => '2348000000000',
            'delivery_fee_ngn' => 0,
            'is_open' => true,
            'accepts_orders' => true,
        ];
    }
}

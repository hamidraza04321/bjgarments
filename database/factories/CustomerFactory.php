<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '03'.fake()->unique()->numerify('#########'),
            'city' => fake()->randomElement(['Lahore', 'Karachi', 'Islamabad', 'Multan']),
            'address' => fake()->streetAddress(),
        ];
    }

    public function blocked(): static
    {
        return $this->state(['is_blocked' => true, 'blocked_reason' => 'Fake orders']);
    }
}

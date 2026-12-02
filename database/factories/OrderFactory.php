<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Plain orders without items; use PlaceOrder when stock matters.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(10, 80) * 100;

        return [
            'customer_id' => Customer::factory(),
            'customer_name' => fn (array $attributes) => Customer::find($attributes['customer_id'])?->name ?? fake()->name(),
            'phone' => fn (array $attributes) => Customer::find($attributes['customer_id'])?->phone ?? '03001234567',
            'city' => 'Lahore',
            'address' => fake()->streetAddress(),
            'subtotal' => $subtotal,
            'shipping' => 250,
            'total' => $subtotal + 250,
        ];
    }
}

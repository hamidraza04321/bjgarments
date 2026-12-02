<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $price = fake()->numberBetween(15, 90) * 100;

        return [
            'category_id' => Category::factory(),
            'name' => ucwords(fake()->unique()->words(3, true)),
            'sku' => strtoupper(fake()->unique()->bothify('BJ-####')),
            'short_description' => fake()->sentence(),
            'description' => '<p>'.fake()->paragraph().'</p>',
            'price' => $price,
            'compare_at_price' => null,
            'cost_price' => round($price * 0.6),
            'stock' => fake()->numberBetween(10, 60),
            'low_stock_threshold' => 5,
            'is_active' => true,
        ];
    }

    public function onSale(int $percent = 20): static
    {
        return $this->state(fn (array $attributes) => [
            'compare_at_price' => round($attributes['price'] / (1 - $percent / 100), -1),
        ]);
    }
}

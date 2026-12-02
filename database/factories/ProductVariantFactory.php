<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory()->state(['has_variants' => true]),
            'size_id' => Size::factory(),
            'color_id' => null,
            'stock' => fake()->numberBetween(0, 20),
            'is_active' => true,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Color;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Color>
 */
class ColorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->colorName()),
            'hex' => fake()->hexColor(),
            'sort_order' => fake()->numberBetween(0, 50),
        ];
    }
}

<?php

namespace Database\Seeders;

use App\Models\Color;
use App\Models\Size;
use Illuminate\Database\Seeder;

/**
 * Common clothing sizes and colours so the owner can start adding products
 * straight away. Only adds what is missing; edits in the admin are kept.
 */
class CatalogDefaultsSeeder extends Seeder
{
    private const SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'Free Size'];

    private const COLORS = [
        'Black' => '#111827',
        'White' => '#ffffff',
        'Off White' => '#f5f0e6',
        'Beige' => '#d6c3a5',
        'Maroon' => '#7f1d1d',
        'Red' => '#dc2626',
        'Pink' => '#f472b6',
        'Navy Blue' => '#1e3a8a',
        'Sky Blue' => '#7dd3fc',
        'Green' => '#15803d',
        'Mustard' => '#ca8a04',
        'Grey' => '#6b7280',
    ];

    public function run(): void
    {
        foreach (self::SIZES as $i => $name) {
            Size::firstOrCreate(['name' => $name], ['sort_order' => $i]);
        }

        $i = 0;
        foreach (self::COLORS as $name => $hex) {
            Color::firstOrCreate(['name' => $name], ['hex' => $hex, 'sort_order' => $i++]);
        }
    }
}

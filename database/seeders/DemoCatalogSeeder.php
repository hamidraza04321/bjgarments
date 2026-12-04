<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Sample categories and products for trying out the admin and website.
 * Not part of the normal seed: run with
 *   php artisan db:seed --class=DemoCatalogSeeder
 * It does nothing if the store already has products.
 */
class DemoCatalogSeeder extends Seeder
{
    private const CATEGORIES = [
        'Men' => ['Kurta', 'Shalwar Kameez', 'T-Shirts'],
        'Women' => ['Lawn Suits', 'Kurtis', 'Dupattas'],
        'Kids' => [],
    ];

    /**
     * name, category, price, old price, cost, stock (or per-variant), sizes, colours, tint, flags
     *
     * @var list<array<string, mixed>>
     */
    private const PRODUCTS = [
        ['Embroidered Cotton Kurta', 'Kurta', 3490, 4290, 2100, 6, ['S', 'M', 'L', 'XL'], ['White', 'Black'], '#e2e8f0', ['featured', 'new', 'eid']],
        ['Classic Wash & Wear Shalwar Kameez', 'Shalwar Kameez', 4990, null, 3000, 5, ['M', 'L', 'XL', 'XXL'], ['Off White', 'Grey', 'Navy Blue'], '#cbd5e1', ['featured', 'eid']],
        ['Premium Linen Kurta', 'Kurta', 5490, 6490, 3300, 3, ['M', 'L', 'XL'], ['Beige', 'Maroon'], '#d6c3a5', ['new', 'eid']],
        ['Graphic Cotton T-Shirt', 'T-Shirts', 1490, 1990, 750, 8, ['S', 'M', 'L', 'XL'], ['Black', 'White', 'Mustard'], '#1f2937', ['new', 'sale']],
        ['Basic Crew Neck T-Shirt', 'T-Shirts', 990, null, 520, 12, ['S', 'M', 'L'], ['Grey', 'Navy Blue'], '#6b7280', ['sale']],
        ['3-Piece Printed Lawn Suit', 'Lawn Suits', 6490, 7990, 4100, null, [], [], '#f9a8d4', ['featured', 'new', 'eid'], 14],
        ['Chikankari Lawn Kurti', 'Kurtis', 2990, null, 1750, 4, ['S', 'M', 'L'], ['White', 'Pink', 'Sky Blue'], '#fbcfe8', ['featured']],
        ['Block Print Cotton Kurti', 'Kurtis', 2490, 2990, 1400, 2, ['S', 'M', 'L'], ['Mustard', 'Green'], '#fde68a', ['sale']],
        ['Chiffon Embroidered Dupatta', 'Dupattas', 1890, null, 1000, null, [], [], '#fecdd3', ['new'], 3],
        ['Kids Cotton Kurta Pajama', 'Kids', 2290, 2790, 1300, null, [], [], '#bae6fd', ['eid'], 0],
    ];

    /**
     * Free Pexels photos (pexels.com/license) in database/demo-photos, by product index.
     *
     * @var array<int, list<string>>
     */
    private const PHOTOS = [
        0 => ['kurta-black.jpg', 'kurta-black-2.jpg'],
        1 => ['shalwar-kameez-blue.jpg'],
        2 => ['kurta-maroon.jpg'],
        3 => ['tshirt-black.jpg'],
        4 => ['tshirt-white.jpg'],
        5 => ['lawn-suit-blue.jpg'],
        6 => ['kurti-chikankari.jpg'],
        7 => ['kurti-green.jpg'],
        8 => ['dupatta-pink.jpg'],
        9 => ['kids-kurta.jpg'],
    ];

    public function run(): void
    {
        if (Product::query()->exists()) {
            $this->command?->warn('Products already exist, so no demo data was added.');

            return;
        }

        $this->call(CatalogDefaultsSeeder::class);

        $categories = $this->categories();

        $eid = Collection::create([
            'name' => 'Eid Collection 2026',
            'description' => 'Festive picks for the whole family.',
            'is_featured' => true,
            'sort_order' => 0,
        ]);
        $sale = Collection::create([
            'name' => 'Winter Sale',
            'description' => 'Selected styles at special prices.',
            'sort_order' => 1,
        ]);

        $sizes = Size::pluck('id', 'name');
        $colors = Color::pluck('id', 'name');

        foreach (self::PRODUCTS as $i => $row) {
            [$name, $category, $price, $old, $cost, $perVariant, $sizeNames, $colorNames, $tint, $flags] = $row;
            $simpleStock = $row[10] ?? 0;
            $hasVariants = $sizeNames !== [] || $colorNames !== [];

            $product = Product::create([
                'category_id' => $categories[$category],
                'name' => $name,
                'sku' => 'BJ-'.(1001 + $i),
                'short_description' => 'Comfortable everyday wear in soft, breathable fabric.',
                'description' => '<p>Made from quality fabric with neat stitching and a comfortable fit.</p>'
                    .'<ul><li>Machine washable</li><li>Colour may vary slightly from the photo</li></ul>',
                'images' => $this->photos($i) ?: [$this->demoImage($name, $tint, $i)],
                'price' => $price,
                'compare_at_price' => $old,
                'cost_price' => $cost,
                'has_variants' => $hasVariants,
                'stock' => $hasVariants ? 0 : $simpleStock,
                'is_featured' => in_array('featured', $flags, true),
                'is_new_arrival' => in_array('new', $flags, true),
            ]);

            $sort = 0;
            foreach ($sizeNames ?: [null] as $size) {
                foreach ($colorNames ?: [null] as $color) {
                    if (! $hasVariants) {
                        continue;
                    }

                    $product->variants()->create([
                        'size_id' => $size ? $sizes[$size] : null,
                        'color_id' => $color ? $colors[$color] : null,
                        'stock' => max(0, $perVariant - ($sort % 3)),
                        'sort_order' => $sort++,
                    ]);
                }
            }

            if (in_array('eid', $flags, true)) {
                $eid->products()->attach($product, ['sort_order' => $i]);
            }

            if (in_array('sale', $flags, true)) {
                $sale->products()->attach($product, ['sort_order' => $i]);
            }
        }
    }

    /** @return array<string, int> category name => id */
    private function categories(): array
    {
        $ids = [];
        $sort = 0;

        foreach (self::CATEGORIES as $parentName => $children) {
            $parent = Category::create(['name' => $parentName, 'sort_order' => $sort++]);
            $ids[$parentName] = $parent->id;

            foreach ($children as $j => $childName) {
                $ids[$childName] = Category::create([
                    'name' => $childName,
                    'parent_id' => $parent->id,
                    'sort_order' => $j,
                ])->id;
            }
        }

        return $ids;
    }

    /**
     * Copies the product's demo photos into public storage.
     *
     * @return list<string> stored paths, empty when the photos are missing
     */
    private function photos(int $index): array
    {
        $paths = [];

        foreach (self::PHOTOS[$index] ?? [] as $file) {
            $source = database_path('demo-photos/'.$file);

            if (! is_file($source)) {
                return [];
            }

            $path = 'products/demo-'.$file;
            Storage::disk('public')->put($path, (string) file_get_contents($source));
            $paths[] = $path;
        }

        return $paths;
    }

    /** Draws a simple garment picture so demo products are not blank. */
    private function demoImage(string $name, string $tint, int $index): string
    {
        $w = 600;
        $h = 750;
        $img = imagecreatetruecolor($w, $h);

        [$r, $g, $b] = sscanf($tint, '#%02x%02x%02x');

        // Soft vertical background gradient.
        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            $c = imagecolorallocate($img, (int) (248 - 10 * $t), (int) (245 - 12 * $t), (int) (242 - 8 * $t));
            imageline($img, 0, $y, $w, $y, $c);
        }

        $cloth = imagecolorallocate($img, $r, $g, $b);
        $shade = imagecolorallocate($img, (int) ($r * 0.82), (int) ($g * 0.82), (int) ($b * 0.82));

        // Kurta-like silhouette: shoulders, sleeves and a long body.
        $body = [
            220, 140, 260, 120, 300, 150, 340, 120, 380, 140,
            470, 190, 500, 330, 445, 345, 420, 260,
            430, 640, 170, 640, 180, 260,
            155, 345, 100, 330, 130, 190,
        ];
        imagefilledpolygon($img, $body, $shade);
        imagefilledpolygon($img, array_map(fn ($v, $k) => $k % 2 ? $v - 6 : $v, $body, array_keys($body)), $cloth);

        // Placket line.
        imagesetthickness($img, 3);
        imageline($img, 300, 150, 300, 300, $shade);

        $path = 'products/demo-'.($index + 1).'-'.Str::slug($name).'.jpg';

        ob_start();
        imagejpeg($img, null, 85);
        Storage::disk('public')->put($path, (string) ob_get_clean());
        imagedestroy($img);

        return $path;
    }
}

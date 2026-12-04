<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Collection;
use App\Models\Coupon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Demo home banners and a sample coupon so a fresh install looks alive.
 * Safe to run again: it skips what already exists. Delete before going live.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        if (! Banner::query()->exists()) {
            $collection = Collection::query()->active()->orderByDesc('is_featured')->first();

            Banner::create([
                'eyebrow' => 'New season',
                'title' => $collection?->name ?? 'The new collection is here',
                'subtitle' => 'Hand-finished kurtas, lawn suits and dupattas for the whole family. Pay cash when it arrives.',
                'button_text' => 'Shop the collection',
                'link' => $collection ? '/collection/'.$collection->slug : '/shop',
                'image' => $this->photo('banner-boutique.jpg') ?? $this->picture('banners/demo-1.jpg', [44, 22, 35], [138, 28, 64]),
                'text_position' => 'left',
                'sort_order' => 1,
            ]);

            Banner::create([
                'eyebrow' => 'Free delivery',
                'title' => 'Everyday comfort, delivered',
                'subtitle' => 'Soft cotton basics for home and office.',
                'button_text' => 'Browse everything',
                'link' => '/shop',
                'image' => $this->photo('banner-racks.jpg') ?? $this->picture('banners/demo-2.jpg', [243, 236, 227], [214, 196, 170]),
                'text_position' => 'center',
                'dark_text' => true,
                'sort_order' => 2,
            ]);
        }

        Coupon::query()->firstOrCreate(['code' => 'WELCOME10'], [
            'description' => '10% off the first order',
            'type' => 'percent',
            'value' => 10,
            'max_discount' => 1000,
            'first_order_only' => true,
        ]);
    }

    /** Copies a free Pexels photo from database/demo-photos, or null when it is missing. */
    private function photo(string $file): ?string
    {
        $source = database_path('demo-photos/'.$file);

        if (! is_file($source)) {
            return null;
        }

        $path = 'banners/demo-'.$file;
        Storage::disk('public')->put($path, (string) file_get_contents($source));

        return $path;
    }

    /**
     * Draws a wide banner: a colour wash with a few garment shapes on the right.
     *
     * @param  array{int, int, int}  $from
     * @param  array{int, int, int}  $to
     */
    private function picture(string $path, array $from, array $to): string
    {
        $w = 1920;
        $h = 800;
        $img = imagecreatetruecolor($w, $h);

        for ($x = 0; $x < $w; $x += 2) {
            $t = $x / $w;
            $c = imagecolorallocate($img, ...array_map(fn ($a, $b) => (int) ($a + ($b - $a) * $t), $from, $to));
            imagefilledrectangle($img, $x, 0, $x + 1, $h, $c);
        }

        $tints = [[190, 18, 60], [176, 132, 71], [250, 246, 240]];

        foreach ([[1180, 0.95], [1450, 1.15], [1700, 0.9]] as $i => [$cx, $scale]) {
            [$r, $g, $b] = $tints[$i];
            $cloth = imagecolorallocatealpha($img, $r, $g, $b, 20);
            $shape = [-80, -260, -40, -280, 0, -250, 40, -280, 80, -260, 170, -210, 200, -70, 145, -55, 120, -140, 130, 240, -130, 240, -120, -140, -145, -55, -200, -70, -170, -210];
            $points = [];

            foreach ($shape as $k => $v) {
                $points[] = $k % 2 ? (int) ($h / 2 + 60 + $v * $scale) : (int) ($cx + $v * $scale);
            }

            imagefilledpolygon($img, $points, $cloth);
        }

        ob_start();
        imagejpeg($img, null, 86);
        Storage::disk('public')->put($path, (string) ob_get_clean());
        imagedestroy($img);

        return $path;
    }
}

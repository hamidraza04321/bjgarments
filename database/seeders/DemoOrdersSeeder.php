<?php

namespace Database\Seeders;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Sample customers, orders from the last 30 days and product reviews, so the
 * admin dashboard and product pages have something to show.
 * Not part of the normal seed: run after DemoCatalogSeeder with
 *   php artisan db:seed --class=DemoOrdersSeeder
 * It does nothing if the store already has orders. Delete before going live.
 */
class DemoOrdersSeeder extends Seeder
{
    /** name, phone, city, address */
    private const CUSTOMERS = [
        ['Ayesha Khan', '03001234501', 'Lahore', 'House 12, Block C, Model Town'],
        ['Bilal Ahmed', '03211234502', 'Karachi', 'Flat 4, Gulshan-e-Iqbal Block 13'],
        ['Fatima Noor', '03331234503', 'Islamabad', 'Street 7, G-11/2'],
        ['Usman Tariq', '03451234504', 'Faisalabad', 'House 88, Peoples Colony'],
        ['Sana Javed', '03011234505', 'Rawalpindi', 'Lane 3, Satellite Town'],
        ['Hamza Ali', '03121234506', 'Multan', 'House 21, Gulgasht Colony'],
        ['Mariam Siddiqui', '03341234507', 'Lahore', 'House 5, DHA Phase 4'],
        ['Zain Malik', '03061234508', 'Peshawar', 'Street 2, Hayatabad Phase 3'],
        ['Hira Aslam', '03221234509', 'Karachi', 'House 9, North Nazimabad Block H'],
        ['Ahmed Raza', '03471234510', 'Sialkot', 'Near Allama Iqbal Chowk, Kashmir Road'],
        ['Iqra Shah', '03151234511', 'Hyderabad', 'House 30, Latifabad Unit 7'],
        ['Omar Farooq', '03031234512', 'Gujranwala', 'Street 11, Satellite Town'],
    ];

    /** days ago, customer index, status, source, [product index => qty] */
    private const ORDERS = [
        [29, 0, 'delivered', 'website', [5 => 1]],
        [27, 1, 'delivered', 'website', [0 => 1, 3 => 2]],
        [25, 2, 'delivered', 'whatsapp', [6 => 1, 8 => 1]],
        [24, 3, 'delivered', 'website', [1 => 1]],
        [22, 4, 'returned', 'website', [7 => 1]],
        [21, 5, 'delivered', 'phone', [2 => 1]],
        [19, 6, 'delivered', 'website', [5 => 2]],
        [18, 7, 'cancelled', 'website', [4 => 3]],
        [16, 0, 'delivered', 'website', [9 => 1, 8 => 1]],
        [15, 8, 'delivered', 'social', [6 => 1]],
        [13, 9, 'delivered', 'website', [0 => 1]],
        [12, 10, 'delivered', 'website', [3 => 1, 4 => 2]],
        [10, 11, 'delivered', 'whatsapp', [1 => 1, 9 => 1]],
        [9, 2, 'delivered', 'website', [5 => 1, 7 => 1]],
        [8, 1, 'shipped', 'website', [2 => 1]],
        [6, 3, 'shipped', 'website', [6 => 2]],
        [5, 6, 'shipped', 'phone', [0 => 1, 8 => 1]],
        [4, 4, 'confirmed', 'website', [5 => 1]],
        [3, 7, 'confirmed', 'whatsapp', [1 => 2]],
        [2, 9, 'confirmed', 'website', [3 => 1]],
        [1, 5, 'pending', 'website', [7 => 1, 8 => 1]],
        [1, 8, 'pending', 'website', [9 => 2]],
        [0, 10, 'pending', 'social', [6 => 1]],
        [0, 11, 'pending', 'website', [0 => 1, 2 => 1]],
    ];

    /** product index => [customer index, rating, text] */
    private const REVIEWS = [
        0 => [[1, 5, 'Embroidery is very neat and the fabric feels soft. Fits true to size.'], [9, 4, 'Good quality kurta, delivery took 3 days.']],
        1 => [[3, 5, 'Wash and wear quality is excellent, no wrinkles after a full day.'], [11, 5, 'Bought for Eid, everyone liked it.']],
        2 => [[5, 4, 'Linen is breathable, colour is a little darker than the photo.']],
        3 => [[1, 4, 'Nice print, cotton is thick. Worth the price.']],
        5 => [[0, 5, 'Beautiful print and the dupatta is lovely. Ordering another colour.'], [6, 5, 'Same as the picture, stitching quality is great.'], [2, 4, 'Very nice lawn, slightly long shirt for me.']],
        6 => [[2, 5, 'Chikankari work is so delicate. Really happy with it.'], [8, 4, 'Pretty kurti, fast delivery to Karachi.']],
        8 => [[0, 5, 'Soft chiffon and the colours are bright.']],
        9 => [[0, 5, 'My son loved it, good stitching for kids wear.'], [11, 4, 'Nice set, size runs a bit big.']],
    ];

    public function run(): void
    {
        if (Order::query()->exists()) {
            $this->command?->warn('Orders already exist, so no demo orders were added.');

            return;
        }

        $products = Product::query()->with(['variants.size', 'variants.color'])->orderBy('id')->get()->values();

        if ($products->isEmpty()) {
            $this->command?->warn('Run DemoCatalogSeeder first: there are no products.');

            return;
        }

        $customers = collect(self::CUSTOMERS)->map(fn (array $c) => Customer::query()->firstOrCreate(
            ['phone' => $c[1]],
            ['name' => $c[0], 'city' => $c[2], 'address' => $c[3]],
        ));

        foreach (self::ORDERS as $n => [$daysAgo, $customerIndex, $status, $source, $lines]) {
            $this->order($n, $daysAgo, $customers[$customerIndex], OrderStatus::from($status), OrderSource::from($source), $lines, $products);
        }

        foreach (self::REVIEWS as $productIndex => $reviews) {
            foreach ($reviews as $k => [$customerIndex, $rating, $body]) {
                $customer = $customers[$customerIndex];
                $review = Review::create([
                    'product_id' => $products[$productIndex]->id,
                    'customer_id' => $customer->id,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'city' => $customer->city,
                    'rating' => $rating,
                    'body' => $body,
                    'is_verified' => true,
                    'is_approved' => true,
                ]);
                $review->forceFill(['created_at' => now()->subDays(12 - $k * 3)])->saveQuietly();
            }
        }
    }

    /**
     * @param  array<int, int>  $lines  product index => quantity
     * @param  \Illuminate\Support\Collection<int, Product>  $products
     */
    private function order(int $n, int $daysAgo, Customer $customer, OrderStatus $status, OrderSource $source, array $lines, $products): void
    {
        $placedAt = Carbon::now()->subDays($daysAgo)->setTime(10 + ($n * 3) % 11, ($n * 17) % 60);

        $items = [];
        $subtotal = 0;

        foreach ($lines as $productIndex => $qty) {
            $product = $products[$productIndex];
            $variant = $product->variants->isNotEmpty() ? $product->variants[$n % $product->variants->count()] : null;
            $price = (float) ($variant?->price ?? $product->price);
            $subtotal += $price * $qty;

            $items[] = [
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'product_name' => $product->name,
                'variant_label' => $variant ? collect([$variant->size?->name, $variant->color?->name])->filter()->implode(' / ') : null,
                'sku' => $variant?->sku ?? $product->sku,
                'image' => $product->mainImage(),
                'unit_price' => $price,
                'unit_cost' => $product->cost_price,
                'quantity' => $qty,
                'line_total' => $price * $qty,
            ];
        }

        $shipping = $subtotal >= 5000 ? 0 : 250;

        $order = new Order([
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'phone' => $customer->phone,
            'city' => $customer->city,
            'address' => $customer->address,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $subtotal + $shipping,
            'status' => $status,
            'source' => $source,
            'payment_status' => match ($status) {
                OrderStatus::Delivered => PaymentStatus::Paid,
                OrderStatus::Returned => PaymentStatus::Refunded,
                default => PaymentStatus::Unpaid,
            },
            'courier' => in_array($status, [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Returned], true) ? ['TCS', 'Leopards', 'M&P'][$n % 3] : null,
            'tracking_number' => in_array($status, [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Returned], true) ? (string) (7700120000 + $n * 137) : null,
        ]);
        $order->created_at = $placedAt;
        $order->updated_at = $placedAt;

        // Timestamps for each step the order went through.
        $path = match ($status) {
            OrderStatus::Pending => [],
            OrderStatus::Confirmed => [OrderStatus::Confirmed],
            OrderStatus::Shipped => [OrderStatus::Confirmed, OrderStatus::Shipped],
            OrderStatus::Delivered => [OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered],
            OrderStatus::Returned => [OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Returned],
            OrderStatus::Cancelled => [OrderStatus::Cancelled],
        };
        $at = $placedAt->copy();

        foreach ($path as $step) {
            $at = $at->copy()->addHours($step === OrderStatus::Confirmed ? 3 : 30);
            $column = match ($step) {
                OrderStatus::Confirmed => 'confirmed_at',
                OrderStatus::Shipped => 'shipped_at',
                OrderStatus::Delivered => 'delivered_at',
                OrderStatus::Returned => 'returned_at',
                OrderStatus::Cancelled => 'cancelled_at',
                default => null,
            };
            $order->{$column} = $at->isFuture() ? now() : $at;
        }

        $order->save();
        $order->items()->createMany($items);

        $this->event($order, OrderEvent::CREATED, null, OrderStatus::Pending, 'Order received: '.$source->getLabel(), $placedAt);
        $from = OrderStatus::Pending;

        foreach ($path as $step) {
            $column = match ($step) {
                OrderStatus::Confirmed => 'confirmed_at',
                OrderStatus::Shipped => 'shipped_at',
                OrderStatus::Delivered => 'delivered_at',
                OrderStatus::Returned => 'returned_at',
                OrderStatus::Cancelled => 'cancelled_at',
            };
            $this->event($order, OrderEvent::STATUS, $from, $step, null, $order->{$column});
            $from = $step;
        }
    }

    private function event(Order $order, string $type, ?OrderStatus $from, OrderStatus $to, ?string $note, Carbon $at): void
    {
        $event = $order->events()->create(['type' => $type, 'from_status' => $from, 'to_status' => $to, 'note' => $note]);
        $event->forceFill(['created_at' => $at])->saveQuietly();
    }
}

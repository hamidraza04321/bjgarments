<?php

namespace App\Support\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Cart\Cart;
use App\Support\Cart\CartLine;
use Illuminate\Support\Facades\DB;

/**
 * Turns the cart into an order.
 *
 * Runs in one transaction with the product rows locked, so two customers
 * can never buy the last piece at the same time. Stock is taken off as
 * soon as the order is placed; cancelling (Phase 4) puts it back.
 */
class PlaceOrder
{
    public function __construct(private readonly Cart $cart) {}

    /**
     * @param  array{customer_name: string, phone: string, email?: ?string, city: string, address: string, notes?: ?string}  $customer
     *
     * @throws OrderException when the cart is empty or something sold out
     */
    public function __invoke(array $customer, PaymentMethod $payment, ?string $ip = null): Order
    {
        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            throw new OrderException('Your cart is empty.');
        }

        $order = DB::transaction(function () use ($lines, $customer, $payment, $ip): Order {
            $products = Product::query()
                ->whereIn('id', $lines->pluck('product.id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $variants = ProductVariant::query()
                ->with('size', 'color')
                ->whereIn('id', $lines->pluck('variant.id')->filter())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $problems = [];
            $rows = [];
            $subtotal = 0.0;

            foreach ($lines as $line) {
                /** @var CartLine $line */
                $product = $products->get($line->product->id);
                $variant = $line->variant ? $variants->get($line->variant->id) : null;
                $available = $product ? Cart::availableFor($product, $variant) : 0;

                if (! $product || ($line->variant && ! $variant) || $available < $line->quantity) {
                    $problems[] = $line->product->name.($line->label() ? ' ('.$line->label().')' : '')
                        .($available > 0 ? " – only {$available} left" : ' – sold out');

                    continue;
                }

                $unitPrice = $variant?->price !== null ? (float) $variant->price : (float) $product->price;
                $lineTotal = round($unitPrice * $line->quantity, 2);
                $subtotal += $lineTotal;

                $rows[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'data' => [
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'product_name' => $product->name,
                        'variant_label' => $variant?->label(),
                        'sku' => $variant?->sku ?: $product->sku,
                        'image' => $product->mainImage(),
                        'unit_price' => $unitPrice,
                        'unit_cost' => $product->cost_price,
                        'quantity' => $line->quantity,
                        'line_total' => $lineTotal,
                    ],
                ];
            }

            if ($problems !== []) {
                throw new OrderException('Some items in your cart are no longer available: '.implode('; ', $problems).'. Please update your cart.');
            }

            $shipping = Cart::shippingFor($subtotal);

            $order = Order::create([
                'customer_name' => trim($customer['customer_name']),
                'phone' => Order::normalizePhone($customer['phone']),
                'email' => ($customer['email'] ?? null) ?: null,
                'city' => trim($customer['city']),
                'address' => trim($customer['address']),
                'notes' => ($customer['notes'] ?? null) ?: null,
                'subtotal' => $subtotal,
                'discount' => 0,
                'shipping' => $shipping,
                'total' => round($subtotal + $shipping, 2),
                'payment_method' => $payment,
                'payment_status' => PaymentStatus::Unpaid,
                'status' => OrderStatus::Pending,
                'ip_address' => $ip,
            ]);

            foreach ($rows as $row) {
                $order->items()->create($row['data']);

                if ($row['product']->track_stock) {
                    if ($row['variant']) {
                        // decrement() skips the "saved" event, so re-total here.
                        $row['variant']->decrement('stock', $row['data']['quantity']);
                        $row['product']->syncStockFromVariants();
                    } else {
                        $row['product']->decrement('stock', $row['data']['quantity']);
                    }
                }
            }

            return $order;
        });

        $this->cart->clear();

        return $order->load('items');
    }
}

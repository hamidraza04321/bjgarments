<?php

namespace App\Support\Orders;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Cart\Cart;
use App\Support\Cart\CartLine;
use Illuminate\Support\Facades\DB;

/**
 * Creates orders, from the website cart or entered by staff.
 *
 * Runs in one transaction with the product rows locked, so two customers
 * can never buy the last piece at the same time. Stock is taken off as
 * soon as the order is placed; cancelling or returning puts it back.
 */
class PlaceOrder
{
    public function __construct(private readonly Cart $cart) {}

    /**
     * Website checkout: turns the shopper's cart into an order.
     *
     * @param  array{customer_name: string, phone: string, email?: ?string, city: string, address: string, notes?: ?string}  $customer
     *
     * @throws OrderException when the cart is empty, something sold out or the number is blocked
     */
    public function __invoke(array $customer, PaymentMethod $payment, ?string $ip = null): Order
    {
        $lines = $this->cart->lines();

        if ($lines->isEmpty()) {
            throw new OrderException('Your cart is empty.');
        }

        if (Customer::query()->where('phone', Order::normalizePhone($customer['phone']))->where('is_blocked', true)->exists()) {
            throw new OrderException('We could not place this order online. Please contact us on WhatsApp to order.');
        }

        $order = $this->create(
            $lines->map(fn (CartLine $line) => [
                'product_id' => $line->product->id,
                'variant_id' => $line->variant?->id,
                'quantity' => $line->quantity,
            ])->all(),
            $customer,
            $payment,
            ['source' => OrderSource::Website, 'ip' => $ip, 'coupon' => $this->cart->couponCode()],
        );

        $this->cart->clear();
        NewOrderAlert::send($order);

        return $order;
    }

    /**
     * @param  iterable<array{product_id: int, variant_id: ?int, quantity: int}>  $requested
     * @param  array{customer_name: string, phone: string, email?: ?string, city: string, address: string, notes?: ?string}  $customer
     * @param  array{source?: OrderSource, user?: ?User, ip?: ?string, shipping?: int|float|string|null, discount?: int|float|string|null, confirmed?: bool, admin_notes?: ?string, coupon?: ?string}  $options
     *
     * @throws OrderException when nothing was asked for or something is not in stock
     */
    public function create(iterable $requested, array $customer, PaymentMethod $payment, array $options = []): Order
    {
        $requested = collect($requested)
            ->filter(fn (array $line) => ! empty($line['product_id']) && (int) ($line['quantity'] ?? 0) > 0)
            ->values();

        if ($requested->isEmpty()) {
            throw new OrderException('Add at least one item to the order.');
        }

        $source = $options['source'] ?? OrderSource::Website;
        $user = $options['user'] ?? null;

        $order = DB::transaction(function () use ($requested, $customer, $payment, $options, $source, $user): Order {
            $products = Product::query()
                ->whereIn('id', $requested->pluck('product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $variants = ProductVariant::query()
                ->with('size', 'color')
                ->whereIn('id', $requested->pluck('variant_id')->filter())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // The same piece asked for twice counts as one line.
            $requested = $requested
                ->groupBy(fn (array $line) => $line['product_id'].'-'.($line['variant_id'] ?? 0))
                ->map(fn ($group) => [...$group->first(), 'quantity' => $group->sum(fn ($line) => (int) $line['quantity'])])
                ->values();

            $problems = [];
            $rows = [];
            $subtotal = 0.0;

            foreach ($requested as $line) {
                $product = $products->get($line['product_id']);
                $variant = $line['variant_id'] ? $variants->get($line['variant_id']) : null;
                $name = $product?->name ?? 'An item';
                $label = $variant?->label();

                if (! $product || ($line['variant_id'] && ($variant?->product_id !== $product->id)) || ($product->has_variants && ! $variant)) {
                    $problems[] = $name.($product?->has_variants && ! $variant ? ' – choose a size or colour' : ' – no longer available');

                    continue;
                }

                $available = $this->availableFor($product, $variant, $source);

                if ($available < $line['quantity']) {
                    $problems[] = $name.($label ? " ({$label})" : '').($available > 0 ? " – only {$available} left" : ' – sold out');

                    continue;
                }

                $unitPrice = $variant?->price !== null ? (float) $variant->price : (float) $product->price;
                $lineTotal = round($unitPrice * $line['quantity'], 2);
                $subtotal += $lineTotal;

                $rows[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'data' => [
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'product_name' => $product->name,
                        'variant_label' => $label,
                        'sku' => $variant?->sku ?: $product->sku,
                        'image' => $product->mainImage(),
                        'unit_price' => $unitPrice,
                        'unit_cost' => $product->cost_price,
                        'quantity' => $line['quantity'],
                        'line_total' => $lineTotal,
                    ],
                ];
            }

            if ($problems !== []) {
                throw new OrderException(
                    ($source === OrderSource::Website ? 'Some items in your cart are no longer available: ' : 'Some items cannot be ordered: ')
                    .implode('; ', $problems).($source === OrderSource::Website ? '. Please update your cart.' : '.')
                );
            }

            $phone = Order::normalizePhone($customer['phone']);
            $email = ($customer['email'] ?? null) ?: null;
            $discount = max(0, round((float) ($options['discount'] ?? 0), 2));
            $coupon = null;

            if (filled($options['coupon'] ?? null)) {
                // Locked so two orders cannot both take the last use of a limited code.
                $coupon = Coupon::query()->where('code', Coupon::normalize($options['coupon']))->lockForUpdate()->first()
                    ?? throw new OrderException('The discount code is not valid any more. Please remove it and try again.');

                try {
                    $coupon->ensureUsable($subtotal, $phone);
                } catch (OrderException $e) {
                    throw new OrderException('Discount code '.$coupon->code.': '.$e->getMessage());
                }

                $discount += $coupon->discountFor($subtotal);
            }

            $discount = min($subtotal, $discount);
            $shipping = match (true) {
                isset($options['shipping']) && $options['shipping'] !== '' => max(0, round((float) $options['shipping'], 2)),
                (bool) $coupon?->givesFreeShipping() => 0.0,
                default => Cart::shippingFor($subtotal - $discount),
            };

            // Keep the customer's latest details on their record.
            $record = Customer::query()->firstOrNew(['phone' => $phone]);
            $record->fill(array_filter([
                'name' => trim($customer['customer_name']),
                'email' => $email,
                'city' => trim($customer['city']),
                'address' => trim($customer['address']),
            ]))->save();

            $order = Order::create([
                'customer_id' => $record->id,
                'customer_name' => trim($customer['customer_name']),
                'phone' => $phone,
                'email' => $email,
                'city' => trim($customer['city']),
                'address' => trim($customer['address']),
                'notes' => ($customer['notes'] ?? null) ?: null,
                'admin_notes' => ($options['admin_notes'] ?? null) ?: null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'shipping' => $shipping,
                'total' => round($subtotal - $discount + $shipping, 2),
                'payment_method' => $payment,
                'payment_status' => PaymentStatus::Unpaid,
                'status' => OrderStatus::Pending,
                'source' => $source,
                'created_by' => $user?->id,
                'ip_address' => $options['ip'] ?? null,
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

            $order->log(
                OrderEvent::CREATED,
                ($source === OrderSource::Website ? 'Placed on the website' : 'Entered by staff · '.$source->getLabel())
                    .($coupon ? ' · code '.$coupon->code : ''),
                $user,
                to: OrderStatus::Pending,
            );

            if ($options['confirmed'] ?? false) {
                app(OrderWorkflow::class)->move($order, OrderStatus::Confirmed, $user, ['note' => 'Confirmed with the customer while taking the order.']);
            }

            return $order;
        });

        return $order->refresh()->load('items');
    }

    /**
     * Stock that can be sold. Staff orders are not held to the website's
     * per-order quantity limit.
     */
    protected function availableFor(Product $product, ?ProductVariant $variant, OrderSource $source): int
    {
        if ($source === OrderSource::Website) {
            return Cart::availableFor($product, $variant);
        }

        if ($variant && ! $variant->is_active) {
            return 0;
        }

        if (! $product->track_stock) {
            return PHP_INT_MAX;
        }

        return max(0, $variant ? $variant->stock : $product->stock);
    }
}

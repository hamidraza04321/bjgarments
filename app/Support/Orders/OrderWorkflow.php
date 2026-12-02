<?php

namespace App\Support\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The only place an order's status changes.
 *
 *   Pending → Confirmed → Shipped → Delivered
 *      ↘ Cancelled  ↙         ↘ Returned ↙
 *
 * Cancelling or returning can put the pieces back in stock. The order row
 * is locked while it changes, so a double click cannot restock twice.
 */
class OrderWorkflow
{
    public const NEXT = [
        'pending' => [OrderStatus::Confirmed, OrderStatus::Cancelled],
        'confirmed' => [OrderStatus::Shipped, OrderStatus::Cancelled],
        'shipped' => [OrderStatus::Delivered, OrderStatus::Returned],
        'delivered' => [OrderStatus::Returned],
        'cancelled' => [],
        'returned' => [],
    ];

    public static function canMove(Order $order, OrderStatus $to): bool
    {
        return in_array($to, self::NEXT[$order->status->value] ?? [], true);
    }

    /**
     * @param  array{note?: ?string, courier?: ?string, tracking_number?: ?string, restock?: bool}  $data
     *
     * @throws OrderException when the move is not allowed (for example it already happened)
     */
    public function move(Order $order, OrderStatus $to, ?User $by = null, array $data = []): Order
    {
        DB::transaction(function () use ($order, $to, $by, $data) {
            $fresh = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! self::canMove($fresh, $to)) {
                throw new OrderException("This order is already {$fresh->status->getLabel()} and cannot be marked as {$to->getLabel()}.");
            }

            $from = $fresh->status;
            $fresh->status = $to;

            match ($to) {
                OrderStatus::Confirmed => $fresh->confirmed_at = now(),
                OrderStatus::Shipped => $fresh->fill([
                    'shipped_at' => now(),
                    'courier' => ($data['courier'] ?? null) ?: $fresh->courier,
                    'tracking_number' => ($data['tracking_number'] ?? null) ?: $fresh->tracking_number,
                ]),
                // Cash on delivery: the rider collected the money.
                OrderStatus::Delivered => $fresh->fill(['delivered_at' => now(), 'payment_status' => PaymentStatus::Paid]),
                OrderStatus::Cancelled => $fresh->cancelled_at = now(),
                OrderStatus::Returned => $fresh->returned_at = now(),
                default => null,
            };

            $fresh->save();

            $note = trim((string) ($data['note'] ?? '')) ?: null;
            $restocked = false;

            if (in_array($to, [OrderStatus::Cancelled, OrderStatus::Returned], true) && ($data['restock'] ?? true)) {
                $this->restock($fresh);
                $restocked = true;
            }

            $fresh->log(
                OrderEvent::STATUS,
                collect([
                    $note,
                    $to === OrderStatus::Shipped && $fresh->tracking_number ? "{$fresh->courier} · {$fresh->tracking_number}" : null,
                    $restocked ? 'Items put back in stock.' : null,
                ])->filter()->implode("\n") ?: null,
                $by,
                $from,
                $to,
            );
        });

        return $order->refresh();
    }

    /** Puts the order's pieces back on the shelf. */
    protected function restock(Order $order): void
    {
        $order->loadMissing('items');

        foreach ($order->items as $item) {
            /** @var OrderItem $item */
            $product = Product::withTrashed()->lockForUpdate()->find($item->product_id);

            if (! $product || ! $product->track_stock) {
                continue;
            }

            if ($item->product_variant_id) {
                $variant = ProductVariant::query()->lockForUpdate()->find($item->product_variant_id);

                if ($variant) {
                    $variant->increment('stock', $item->quantity);
                    $product->syncStockFromVariants();
                }

                continue;
            }

            if (! $product->has_variants) {
                $product->increment('stock', $item->quantity);
            }
        }
    }
}

<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'customer_name', 'phone', 'email', 'city', 'address', 'notes',
    'subtotal', 'discount', 'shipping', 'total',
    'payment_method', 'payment_status', 'status',
    'courier', 'tracking_number', 'admin_notes',
    'confirmed_at', 'shipped_at', 'delivered_at', 'cancelled_at', 'ip_address',
])]
class Order extends Model
{
    protected $attributes = [
        'discount' => 0,
        'shipping' => 0,
        'payment_status' => 'unpaid',
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'shipping' => 'decimal:2',
            'total' => 'decimal:2',
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'confirmed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Readable order number from the id, e.g. BJ-10001.
        static::created(function (Order $order): void {
            if (blank($order->order_number)) {
                $order->order_number = config('store.order_prefix').'-'.(10000 + $order->id);
                $order->saveQuietly();
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function itemsCount(): int
    {
        return (int) $this->items->sum('quantity');
    }

    /** Pakistani mobile numbers are stored as 03XXXXXXXXX. */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '92') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '3')) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    public static function isValidPhone(string $phone): bool
    {
        return (bool) preg_match('/^03\d{9}$/', self::normalizePhone($phone));
    }
}

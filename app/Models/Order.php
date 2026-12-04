<?php

namespace App\Models;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'customer_id', 'customer_name', 'phone', 'email', 'city', 'address', 'notes',
    'subtotal', 'discount', 'coupon_id', 'coupon_code', 'shipping', 'total',
    'payment_method', 'payment_status', 'status', 'source', 'created_by',
    'courier', 'tracking_number', 'admin_notes',
    'confirmed_at', 'shipped_at', 'delivered_at', 'cancelled_at', 'returned_at', 'ip_address',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $attributes = [
        'discount' => 0,
        'shipping' => 0,
        'payment_method' => 'cod',
        'payment_status' => 'unpaid',
        'status' => 'pending',
        'source' => 'website',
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
            'source' => OrderSource::class,
            'confirmed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'returned_at' => 'datetime',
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

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function itemsCount(): int
    {
        return (int) $this->items->sum('quantity');
    }

    /** Profit on the goods (before delivery), or null if a cost is missing. */
    public function profit(): ?float
    {
        if ($this->items->contains(fn (OrderItem $item) => $item->unit_cost === null)) {
            return null;
        }

        $margin = $this->items->sum(fn (OrderItem $item) => ((float) $item->unit_price - (float) $item->unit_cost) * $item->quantity);

        return round($margin - (float) $this->discount, 2);
    }

    /** Adds a line to the order history. */
    public function log(string $type, ?string $note = null, ?User $user = null, ?OrderStatus $from = null, ?OrderStatus $to = null): OrderEvent
    {
        return $this->events()->create([
            'type' => $type,
            'note' => $note,
            'user_id' => $user?->id,
            'from_status' => $from,
            'to_status' => $to,
        ]);
    }

    public function whatsappUrl(string $message = ''): string
    {
        return 'https://wa.me/92'.substr($this->phone, 1).($message !== '' ? '?text='.rawurlencode($message) : '');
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

<?php

namespace App\Models;

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Support\Orders\OrderException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A discount code customers type at checkout.
 *
 * A use is an order that carries the code and was not cancelled, so a
 * cancelled order gives its use back.
 */
class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'description', 'type', 'value', 'min_subtotal', 'max_discount',
        'usage_limit', 'per_customer_limit', 'first_order_only', 'starts_at', 'ends_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'decimal:2',
            'min_subtotal' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'usage_limit' => 'integer',
            'per_customer_limit' => 'integer',
            'first_order_only' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Coupon $coupon) {
            $coupon->code = self::normalize($coupon->code);
        });
    }

    public static function normalize(?string $code): string
    {
        return Str::upper(preg_replace('/\s+/', '', (string) $code));
    }

    public static function findByCode(?string $code): ?self
    {
        $code = self::normalize($code);

        return $code === '' ? null : self::query()->where('code', $code)->first();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Orders that count as a use (not cancelled). */
    public function uses(): HasMany
    {
        return $this->orders()->where('status', '!=', OrderStatus::Cancelled->value);
    }

    public function scopeWithUses(Builder $query): void
    {
        $query->withCount(['orders as uses_count' => fn (Builder $query) => $query->where('status', '!=', OrderStatus::Cancelled->value)]);
    }

    /** Rupees off for this subtotal (free-delivery codes take nothing off the items). */
    public function discountFor(float $subtotal): float
    {
        $discount = match ($this->type) {
            CouponType::Percent => round($subtotal * (float) $this->value / 100),
            CouponType::Fixed => (float) $this->value,
            CouponType::FreeShipping => 0.0,
        };

        if ($this->max_discount !== null && (float) $this->max_discount > 0) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return max(0.0, min($discount, $subtotal));
    }

    public function givesFreeShipping(): bool
    {
        return $this->type === CouponType::FreeShipping;
    }

    /** Short customer-facing summary, e.g. "10% off" or "Rs 500 off". */
    public function summary(): string
    {
        return match ($this->type) {
            CouponType::Percent => rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.').'% off',
            CouponType::Fixed => money($this->value).' off',
            CouponType::FreeShipping => 'Free delivery',
        };
    }

    /**
     * Makes sure the code can be used on this order.
     *
     * @param  ?string  $phone  checked for per-customer and first-order rules when known
     *
     * @throws OrderException with a message the customer can read
     */
    public function ensureUsable(float $subtotal, ?string $phone = null): void
    {
        if (! $this->is_active || ($this->starts_at && $this->starts_at->isFuture())) {
            throw new OrderException('This code is not valid.');
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            throw new OrderException('Sorry, this code has expired.');
        }

        if ($this->min_subtotal !== null && $subtotal < (float) $this->min_subtotal) {
            throw new OrderException('Add '.money((float) $this->min_subtotal - $subtotal).' more to use this code.');
        }

        if ($this->usage_limit !== null && $this->uses()->count() >= $this->usage_limit) {
            throw new OrderException('Sorry, this code has been fully used.');
        }

        if (blank($phone)) {
            return;
        }

        $phone = Order::normalizePhone($phone);

        if ($this->first_order_only && Order::query()->where('phone', $phone)->where('status', '!=', OrderStatus::Cancelled->value)->exists()) {
            throw new OrderException('This code is for first orders only.');
        }

        if ($this->per_customer_limit !== null && $this->uses()->where('phone', $phone)->count() >= $this->per_customer_limit) {
            throw new OrderException('You have already used this code.');
        }
    }
}

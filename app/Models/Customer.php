<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shopper, identified by mobile number. Created automatically the first
 * time someone orders; staff can add notes or block fake-order numbers.
 */
#[Fillable(['name', 'phone', 'email', 'city', 'address', 'notes', 'is_blocked', 'blocked_reason'])]
class Customer extends Model
{
    use HasFactory;

    protected $attributes = [
        'is_blocked' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_blocked' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Customer $customer): void {
            $customer->phone = Order::normalizePhone((string) $customer->phone);
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    /** Adds order counts and money spent for lists and the order page. */
    public function scopeWithStats(Builder $query): void
    {
        $query
            ->withCount([
                'orders',
                'orders as delivered_count' => fn (Builder $query) => $query->where('status', OrderStatus::Delivered),
                'orders as failed_count' => fn (Builder $query) => $query->whereIn('status', [OrderStatus::Cancelled, OrderStatus::Returned]),
            ])
            ->withSum(['orders as total_spent' => fn (Builder $query) => $query->where('status', OrderStatus::Delivered)], 'total')
            ->withMax('orders as last_order_at', 'created_at');
    }

    /**
     * Share of finished orders that were delivered (not cancelled or
     * returned). Null until the customer has a finished order.
     */
    public function successRate(): ?int
    {
        $delivered = (int) ($this->delivered_count ?? 0);
        $failed = (int) ($this->failed_count ?? 0);

        if ($delivered + $failed === 0) {
            return null;
        }

        return (int) round($delivered / ($delivered + $failed) * 100);
    }

    public function whatsappUrl(string $message = ''): string
    {
        return 'https://wa.me/92'.substr($this->phone, 1).($message !== '' ? '?text='.rawurlencode($message) : '');
    }
}

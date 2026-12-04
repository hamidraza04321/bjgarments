<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's star rating and comment on a product. Shows on the website
 * once approved; "verified" means that number received this product.
 */
class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'customer_id', 'name', 'phone', 'city', 'rating', 'body',
        'is_verified', 'is_approved', 'reply', 'ip',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_verified' => 'boolean',
            'is_approved' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Keep the product's star average up to date.
        static::saved(fn (Review $review) => $review->product?->refreshRating());
        static::deleted(fn (Review $review) => $review->product?->refreshRating());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('is_approved', true);
    }

    /** Did this number receive this product? */
    public static function boughtBy(int $productId, string $phone): bool
    {
        return Order::query()
            ->where('phone', Order::normalizePhone($phone))
            ->where('status', 'delivered')
            ->whereHas('items', fn (Builder $query) => $query->where('product_id', $productId))
            ->exists();
    }

    /** "Ayesha K." – first name and last initial for the website. */
    public function displayName(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = $parts[0] ?? 'Customer';
        $last = count($parts) > 1 ? mb_strtoupper(mb_substr(end($parts), 0, 1)).'.' : '';

        return trim($first.' '.$last);
    }
}

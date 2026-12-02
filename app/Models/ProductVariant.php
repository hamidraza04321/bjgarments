<?php

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One sellable size/colour combination of a product, with its own stock.
 */
#[Fillable(['product_id', 'size_id', 'color_id', 'sku', 'price', 'stock', 'is_active', 'sort_order'])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    protected $attributes = [
        'stock' => 0,
        'is_active' => true,
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (ProductVariant $variant) => $variant->product?->syncStockFromVariants());
        static::deleted(fn (ProductVariant $variant) => $variant->product?->syncStockFromVariants());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    /** e.g. "M / Black". */
    public function label(): string
    {
        return collect([$this->size?->name, $this->color?->name])->filter()->implode(' / ') ?: 'Default';
    }

    /** The variant's own price, or the product price when none is set. */
    public function effectivePrice(): float
    {
        return (float) ($this->price ?? $this->product->price);
    }
}

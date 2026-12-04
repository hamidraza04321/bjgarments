<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'category_id', 'name', 'slug', 'sku', 'short_description', 'description',
    'images', 'size_chart', 'price', 'compare_at_price', 'cost_price',
    'has_variants', 'track_stock', 'stock', 'low_stock_threshold',
    'is_active', 'is_featured', 'is_new_arrival', 'meta_title', 'meta_description',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasSlug, SoftDeletes;

    public const STOCK_IN = 'in_stock';

    public const STOCK_LOW = 'low_stock';

    public const STOCK_OUT = 'out_of_stock';

    protected $attributes = [
        'has_variants' => false,
        'track_stock' => true,
        'stock' => 0,
        'low_stock_threshold' => 5,
        'is_active' => true,
        'is_featured' => false,
        'is_new_arrival' => false,
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'has_variants' => 'boolean',
            'track_stock' => 'boolean',
            'stock' => 'integer',
            'low_stock_threshold' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_new_arrival' => 'boolean',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Switching back to a simple product drops the old size/colour rows.
        static::saved(function (Product $product): void {
            if (! $product->has_variants && $product->wasChanged('has_variants')) {
                $product->variants()->delete();
            }
        });

        // Permanently deleting a product also removes its uploaded pictures.
        static::forceDeleted(function (Product $product): void {
            $files = array_filter([...($product->images ?? []), $product->size_chart]);
            Storage::disk('public')->delete($files);
        });
    }

    // ---------- Relationships ----------

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)->withPivot('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Re-counts the star average from approved reviews. */
    public function refreshRating(): void
    {
        $stats = $this->reviews()->approved()->selectRaw('count(*) as total, avg(rating) as average')->first();

        $this->forceFill([
            'rating_count' => (int) $stats?->total,
            'rating_avg' => $stats?->total ? round((float) $stats->average, 2) : null,
        ])->saveQuietly();
    }

    // ---------- Scopes ----------

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeLowStock(Builder $query): void
    {
        $query->where('track_stock', true)
            ->where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'low_stock_threshold');
    }

    public function scopeOutOfStock(Builder $query): void
    {
        $query->where('track_stock', true)->where('stock', '<=', 0);
    }

    // ---------- Helpers ----------

    public function mainImage(): ?string
    {
        return $this->images[0] ?? null;
    }

    /** Percent off when a higher "compare at" price is set, else null. */
    public function discountPercent(): ?int
    {
        $compare = (float) $this->compare_at_price;
        $price = (float) $this->price;

        if ($compare <= 0 || $compare <= $price) {
            return null;
        }

        return (int) round(($compare - $price) / $compare * 100);
    }

    /** Profit per piece at the normal price, or null when cost is unknown. */
    public function profit(): ?float
    {
        if ($this->cost_price === null) {
            return null;
        }

        return round((float) $this->price - (float) $this->cost_price, 2);
    }

    public function stockStatus(): string
    {
        if (! $this->track_stock) {
            return self::STOCK_IN;
        }

        return match (true) {
            $this->stock <= 0 => self::STOCK_OUT,
            $this->stock <= $this->low_stock_threshold => self::STOCK_LOW,
            default => self::STOCK_IN,
        };
    }

    /**
     * For products with sizes/colours, the product stock is the sum of
     * its active variants. Called whenever a variant changes.
     */
    public function syncStockFromVariants(): void
    {
        if (! $this->has_variants) {
            return;
        }

        $total = (int) $this->variants()->where('is_active', true)->sum('stock');

        if ($this->stock !== $total) {
            $this->forceFill(['stock' => $total])->saveQuietly();
        }
    }
}

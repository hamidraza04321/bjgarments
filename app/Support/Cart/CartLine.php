<?php

namespace App\Support\Cart;

use App\Models\Product;
use App\Models\ProductVariant;

/**
 * One row in the cart, resolved against the current product data.
 */
final class CartLine
{
    public function __construct(
        public readonly string $key,
        public readonly Product $product,
        public readonly ?ProductVariant $variant,
        public readonly int $quantity,
        public readonly int $available,
    ) {}

    public function unitPrice(): float
    {
        return $this->variant?->price !== null
            ? (float) $this->variant->price
            : (float) $this->product->price;
    }

    public function lineTotal(): float
    {
        return round($this->unitPrice() * $this->quantity, 2);
    }

    public function label(): ?string
    {
        return $this->variant?->label();
    }

    public function image(): ?string
    {
        return $this->product->mainImage();
    }

    /** True when the shop no longer has as many as the customer wants. */
    public function exceedsStock(): bool
    {
        return $this->quantity > $this->available;
    }
}

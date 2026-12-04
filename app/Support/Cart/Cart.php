<?php

namespace App\Support\Cart;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Orders\OrderException;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Session cart for guest shoppers.
 *
 * Only ids and quantities are stored; prices and stock are always read
 * fresh from the database, so a changed price or sold-out item is never
 * charged from stale data.
 */
class Cart
{
    private const SESSION_KEY = 'cart';

    private const COUPON_KEY = 'cart_coupon';

    /** The applied code's record, loaded once per request (false = looked up, none). */
    private Coupon|false|null $coupon = null;

    /** @var Collection<int, CartLine>|null */
    private ?Collection $lines = null;

    public function __construct(private readonly Session $session) {}

    public static function key(int $productId, ?int $variantId): string
    {
        return $variantId ? "p{$productId}-v{$variantId}" : "p{$productId}";
    }

    /** How many pieces of this product/variant can be bought right now. */
    public static function availableFor(Product $product, ?ProductVariant $variant): int
    {
        $max = (int) config('store.cart.max_quantity', 10);

        if (! $product->is_active || ($variant && ! $variant->is_active)) {
            return 0;
        }

        if (! $product->track_stock) {
            return $max;
        }

        return max(0, min($max, $variant ? $variant->stock : $product->stock));
    }

    /**
     * Adds pieces to the cart and returns the new quantity of that line.
     *
     * @throws InvalidArgumentException when the choice is not sellable
     */
    public function add(Product $product, ?ProductVariant $variant, int $quantity = 1): int
    {
        if ($product->has_variants && ! $variant) {
            throw new InvalidArgumentException('Please choose a size or colour.');
        }

        if ($variant && $variant->product_id !== $product->id) {
            throw new InvalidArgumentException('That option does not belong to this product.');
        }

        $available = self::availableFor($product, $variant);

        if ($available < 1) {
            throw new InvalidArgumentException('Sorry, this item is out of stock.');
        }

        $items = $this->raw();
        $key = self::key($product->id, $variant?->id);
        $current = $items[$key]['qty'] ?? 0;
        $new = min($available, $current + max(1, $quantity));

        $items[$key] = ['product_id' => $product->id, 'variant_id' => $variant?->id, 'qty' => $new];
        $this->store($items);

        return $new;
    }

    public function update(string $key, int $quantity): void
    {
        $items = $this->raw();

        if (! isset($items[$key])) {
            return;
        }

        if ($quantity < 1) {
            $this->remove($key);

            return;
        }

        $line = $this->lines()->firstWhere('key', $key);
        $items[$key]['qty'] = min($quantity, max(1, $line?->available ?? $quantity));
        $this->store($items);
    }

    public function remove(string $key): void
    {
        $items = $this->raw();
        unset($items[$key]);
        $this->store($items);
    }

    public function clear(): void
    {
        $this->store([]);
        $this->removeCoupon();
    }

    // ---------- Discount code ----------

    /**
     * Applies a discount code to the cart.
     *
     * @throws OrderException when the code does not exist or cannot be used on this cart
     */
    public function applyCoupon(string $code, ?string $phone = null): Coupon
    {
        $coupon = Coupon::findByCode($code);

        if (! $coupon) {
            throw new OrderException('This code is not valid.');
        }

        $coupon->ensureUsable($this->subtotal(), $phone);

        $this->session->put(self::COUPON_KEY, $coupon->code);
        $this->coupon = $coupon;

        return $coupon;
    }

    public function removeCoupon(): void
    {
        $this->session->forget(self::COUPON_KEY);
        $this->coupon = false;
    }

    public function couponCode(): ?string
    {
        return $this->session->get(self::COUPON_KEY);
    }

    /** The applied code, or null when none is applied or it was deleted since. */
    public function coupon(): ?Coupon
    {
        if ($this->coupon === null) {
            $this->coupon = ($code = $this->couponCode()) ? (Coupon::findByCode($code) ?? false) : false;
        }

        return $this->coupon ?: null;
    }

    /** Why the applied code no longer works on this cart (for example the cart got smaller), or null. */
    public function couponProblem(): ?string
    {
        if (! $this->couponCode()) {
            return null;
        }

        if (! $coupon = $this->coupon()) {
            return 'This code is not valid.';
        }

        try {
            $coupon->ensureUsable($this->subtotal());
        } catch (OrderException $e) {
            return $e->getMessage();
        }

        return null;
    }

    public function discount(): float
    {
        if (! ($coupon = $this->coupon()) || $this->couponProblem()) {
            return 0.0;
        }

        return $coupon->discountFor($this->subtotal());
    }

    /**
     * Cart rows with live product data. Items that were deleted or hidden
     * since they were added are dropped.
     *
     * @return Collection<int, CartLine>
     */
    public function lines(): Collection
    {
        if ($this->lines !== null) {
            return $this->lines;
        }

        $items = $this->raw();

        $products = Product::query()
            ->with('variants.size', 'variants.color')
            ->whereIn('id', array_column($items, 'product_id'))
            ->get()
            ->keyBy('id');

        $lines = collect();
        $changed = false;

        foreach ($items as $key => $item) {
            $product = $products->get($item['product_id']);
            $variant = $item['variant_id'] ? $product?->variants->firstWhere('id', $item['variant_id']) : null;

            if (! $product || ! $product->is_active || ($item['variant_id'] && ! $variant)) {
                unset($items[$key]);
                $changed = true;

                continue;
            }

            $lines->push(new CartLine(
                key: $key,
                product: $product,
                variant: $variant,
                quantity: (int) $item['qty'],
                available: self::availableFor($product, $variant),
            ));
        }

        if ($changed) {
            $this->session->put(self::SESSION_KEY, $items);
        }

        return $this->lines = $lines;
    }

    public function quantityOf(string $key): int
    {
        return (int) ($this->raw()[$key]['qty'] ?? 0);
    }

    public function count(): int
    {
        return (int) array_sum(array_column($this->raw(), 'qty'));
    }

    public function isEmpty(): bool
    {
        return $this->lines()->isEmpty();
    }

    public function subtotal(): float
    {
        return round($this->lines()->sum(fn (CartLine $line) => $line->lineTotal()), 2);
    }

    public function shipping(): float
    {
        if ($this->coupon()?->givesFreeShipping() && ! $this->couponProblem()) {
            return 0.0;
        }

        return self::shippingFor($this->subtotal() - $this->discount());
    }

    public function total(): float
    {
        return round($this->subtotal() - $this->discount() + $this->shipping(), 2);
    }

    public static function shippingFor(float $subtotal): float
    {
        $freeOver = (int) config('store.shipping.free_over');

        if ($subtotal <= 0 || ($freeOver > 0 && $subtotal >= $freeOver)) {
            return 0.0;
        }

        return (float) config('store.shipping.flat_rate');
    }

    /** Rupees still needed for free delivery, or null when not applicable. */
    public function amountForFreeShipping(): ?float
    {
        $freeOver = (int) config('store.shipping.free_over');

        if ($freeOver <= 0) {
            return null;
        }

        return max(0, $freeOver - $this->subtotal());
    }

    public function hasStockProblems(): bool
    {
        return $this->lines()->contains(fn (CartLine $line) => $line->exceedsStock());
    }

    /** @return array<string, array{product_id: int, variant_id: ?int, qty: int}> */
    private function raw(): array
    {
        return (array) $this->session->get(self::SESSION_KEY, []);
    }

    private function store(array $items): void
    {
        $this->session->put(self::SESSION_KEY, $items);
        $this->lines = null;
    }
}

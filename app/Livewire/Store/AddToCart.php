<?php

namespace App\Livewire\Store;

use App\Models\Product;
use App\Support\Cart\Cart;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Size/colour picker, quantity and the buy buttons on a product page.
 * Picking happens in the browser; only "add" talks to the server.
 */
class AddToCart extends Component
{
    #[Locked]
    public int $productId;

    public function mount(Product $product): void
    {
        $this->productId = $product->id;
    }

    public function add(?int $variantId = null, int $quantity = 1, bool $buyNow = false): void
    {
        $product = Product::query()->active()->with('variants.size', 'variants.color')->findOrFail($this->productId);
        $variant = $variantId ? $product->variants->firstWhere('id', $variantId) : null;
        $cart = app(Cart::class);
        $key = Cart::key($product->id, $variant?->id);
        $quantity = max(1, min($quantity, (int) config('store.cart.max_quantity', 10)));
        $before = $cart->quantityOf($key);

        try {
            $after = $cart->add($product, $variant, $quantity);
        } catch (InvalidArgumentException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('cart-updated');

        if ($buyNow) {
            $this->redirectRoute('checkout');

            return;
        }

        if ($after < $before + $quantity) {
            $this->dispatch('toast', message: "Only {$after} available – your cart has the most we can sell.", type: 'error');
        }

        $this->dispatch('open-cart');
    }

    public function render(): View
    {
        $product = Product::query()->with('variants.size', 'variants.color')->findOrFail($this->productId);
        $active = $product->variants->where('is_active', true);

        $picker = [
            'hasVariants' => $product->has_variants,
            'price' => (float) $product->price,
            'compare' => $product->discountPercent() ? (float) $product->compare_at_price : null,
            'stock' => Cart::availableFor($product, null),
            'variants' => $active->map(fn ($variant) => [
                'id' => $variant->id,
                'size' => $variant->size_id,
                'color' => $variant->color_id,
                'price' => $variant->effectivePrice(),
                'stock' => Cart::availableFor($product, $variant),
            ])->values(),
            'sizes' => $active->pluck('size')->filter()->unique('id')->sortBy('sort_order')
                ->map(fn ($size) => ['id' => $size->id, 'name' => $size->name])->values(),
            'colors' => $active->pluck('color')->filter()->unique('id')->sortBy('sort_order')
                ->map(fn ($color) => ['id' => $color->id, 'name' => $color->name, 'hex' => $color->hex])->values(),
            'currency' => config('store.currency', 'Rs'),
            'name' => $product->name,
            'url' => route('product', $product),
            'whatsapp' => whatsapp_link(),
            'lowAt' => (int) $product->low_stock_threshold,
            'tracked' => (bool) $product->track_stock,
        ];

        return view('livewire.store.add-to-cart', compact('product', 'picker'));
    }
}

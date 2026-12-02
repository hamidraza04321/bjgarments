<?php

namespace App\Livewire\Store\Concerns;

use App\Support\Cart\Cart;

/**
 * Quantity buttons shared by the cart drawer and the cart page.
 */
trait ManagesCart
{
    protected function cart(): Cart
    {
        return app(Cart::class);
    }

    public function increment(string $key): void
    {
        $line = $this->cart()->lines()->firstWhere('key', $key);

        if (! $line) {
            return;
        }

        if ($line->quantity >= $line->available) {
            $this->dispatch('toast', message: "Only {$line->available} available.", type: 'error');

            return;
        }

        $this->cart()->update($key, $line->quantity + 1);
        $this->dispatch('cart-updated');
    }

    public function decrement(string $key): void
    {
        $line = $this->cart()->lines()->firstWhere('key', $key);

        if ($line && $line->quantity > 1) {
            $this->cart()->update($key, $line->quantity - 1);
            $this->dispatch('cart-updated');
        }
    }

    /** Lowers a line to what is in stock now. */
    public function fixQuantity(string $key): void
    {
        $line = $this->cart()->lines()->firstWhere('key', $key);

        if ($line) {
            $this->cart()->update($key, $line->available);
            $this->dispatch('cart-updated');
        }
    }

    public function remove(string $key): void
    {
        $this->cart()->remove($key);
        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: 'Removed from your cart.');
    }
}

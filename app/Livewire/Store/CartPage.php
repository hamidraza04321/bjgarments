<?php

namespace App\Livewire\Store;

use App\Livewire\Store\Concerns\ManagesCart;
use App\Support\Storefront;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class CartPage extends Component
{
    use ManagesCart;

    #[On('cart-updated')]
    public function refreshCart(): void {}

    public function render(): View
    {
        $cart = $this->cart();

        $suggestions = $cart->isEmpty()
            ? Storefront::products()->orderByDesc('is_featured')->latest()->take(4)->get()
            : collect();

        return view('livewire.store.cart-page', compact('cart', 'suggestions'))
            ->layoutData(['title' => 'Your cart']);
    }
}

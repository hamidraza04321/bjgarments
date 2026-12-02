<?php

namespace App\Livewire\Store;

use App\Support\Cart\Cart;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class CartButton extends Component
{
    #[On('cart-updated')]
    public function refreshCount(): void {}

    public function render(): View
    {
        return view('livewire.store.cart-button', ['count' => app(Cart::class)->count()]);
    }
}

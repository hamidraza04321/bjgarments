<?php

namespace App\Livewire\Store;

use App\Livewire\Store\Concerns\ManagesCart;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class CartDrawer extends Component
{
    use ManagesCart;

    #[On('cart-updated')]
    public function refreshCart(): void {}

    public function render(): View
    {
        return view('livewire.store.cart-drawer', ['cart' => $this->cart()]);
    }
}

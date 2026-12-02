<?php

namespace App\Livewire\Store;

use App\Models\Order;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Customers look up an order with its number and the phone used to place it.
 */
class TrackOrder extends Component
{
    #[Url(as: 'order', except: '')]
    public string $orderNumber = '';

    public string $phone = '';

    #[Locked]
    public ?int $orderId = null;

    public function track(): void
    {
        $this->validate([
            'orderNumber' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:20'],
        ], [], ['orderNumber' => 'order number']);

        $key = 'track-order:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('orderNumber', 'Too many tries. Please wait a minute and try again.');

            return;
        }

        RateLimiter::hit($key, 60);

        $order = Order::query()
            ->where('order_number', strtoupper(trim($this->orderNumber)))
            ->where('phone', Order::normalizePhone($this->phone))
            ->first();

        if (! $order) {
            $this->orderId = null;
            $this->addError('orderNumber', 'We could not find an order with these details. Please check the order number and phone.');

            return;
        }

        $this->orderId = $order->id;
    }

    public function startOver(): void
    {
        $this->reset('orderNumber', 'phone', 'orderId');
    }

    public function render(): View
    {
        $order = $this->orderId ? Order::with('items')->find($this->orderId) : null;

        return view('livewire.store.track-order', compact('order'))
            ->layoutData(['title' => 'Track your order']);
    }
}

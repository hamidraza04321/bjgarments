<?php

namespace App\Livewire\Store;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Support\Cart\Cart;
use App\Support\Orders\OrderException;
use App\Support\Orders\PlaceOrder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Component;

class Checkout extends Component
{
    public const CITIES = [
        'Karachi', 'Lahore', 'Islamabad', 'Rawalpindi', 'Faisalabad', 'Multan', 'Peshawar', 'Quetta',
        'Gujranwala', 'Sialkot', 'Hyderabad', 'Bahawalpur', 'Sargodha', 'Sukkur', 'Abbottabad', 'Mardan',
        'Sahiwal', 'Okara', 'Rahim Yar Khan', 'Sheikhupura', 'Gujrat', 'Jhelum', 'Kasur', 'Larkana', 'Mirpur',
    ];

    public string $customer_name = '';

    public string $phone = '';

    public string $email = '';

    public string $city = '';

    public string $address = '';

    public string $notes = '';

    public string $payment = 'cod';

    public string $couponCode = '';

    public function mount()
    {
        if (app(Cart::class)->isEmpty()) {
            return $this->redirectRoute('cart');
        }

        // Fill in details from this customer's last order on this device.
        $saved = session('checkout.customer', []);
        foreach (['customer_name', 'phone', 'email', 'city', 'address'] as $field) {
            $this->{$field} = (string) ($saved[$field] ?? '');
        }
    }

    protected function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (! Order::isValidPhone($value)) {
                    $fail('Enter a valid mobile number, e.g. 0300 1234567.');
                }
            }],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['required', 'string', 'min:2', 'max:60'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment' => ['required', 'in:'.implode(',', array_column(PaymentMethod::cases(), 'value'))],
        ];
    }

    protected function messages(): array
    {
        return [
            'customer_name.required' => 'Please enter your full name.',
            'phone.required' => 'Please enter your mobile number.',
            'city.required' => 'Please enter your city.',
            'address.required' => 'Please enter your full address.',
            'address.min' => 'Please add your house number, street and area so the rider can find you.',
        ];
    }

    protected function validationAttributes(): array
    {
        return ['customer_name' => 'name'];
    }

    /** Check each field as the customer leaves it. */
    public function updated(string $property): void
    {
        if (! in_array($property, ['payment', 'couponCode'], true)) {
            $this->validateOnly($property);
        }
    }

    public function applyCoupon(): void
    {
        $this->resetErrorBag('couponCode');
        $code = trim($this->couponCode);

        if ($code === '') {
            $this->addError('couponCode', 'Enter your discount code.');

            return;
        }

        // Stops people guessing codes.
        $key = 'coupon:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('couponCode', 'Too many tries. Please wait a few minutes.');

            return;
        }

        RateLimiter::hit($key, 600);

        try {
            $coupon = app(Cart::class)->applyCoupon($code, Order::isValidPhone($this->phone) ? $this->phone : null);
        } catch (OrderException $e) {
            $this->addError('couponCode', $e->getMessage());

            return;
        }

        $this->couponCode = '';
        $this->dispatch('toast', message: $coupon->summary().' applied', type: 'success');
    }

    public function removeCoupon(): void
    {
        app(Cart::class)->removeCoupon();
    }

    public function placeOrder(PlaceOrder $placeOrder)
    {
        $data = $this->validate();
        $phone = Order::normalizePhone($data['phone']);
        $limit = (int) config('store.checkout.max_orders_per_hour', 5);
        $keys = ['checkout:ip:'.request()->ip(), 'checkout:phone:'.$phone];

        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                $this->addError('order', 'Too many orders in a short time. Please try again later or contact us on WhatsApp.');

                return null;
            }
        }

        try {
            $order = $placeOrder($data, PaymentMethod::from($data['payment']), request()->ip());
        } catch (OrderException $e) {
            $this->addError('order', $e->getMessage());
            $this->dispatch('cart-updated');

            return null;
        }

        foreach ($keys as $key) {
            RateLimiter::hit($key, 3600);
        }

        session()->put('checkout.customer', array_intersect_key($data, array_flip(['customer_name', 'phone', 'email', 'city', 'address'])));
        session()->push('placed_orders', $order->id);

        return $this->redirectRoute('order.placed', $order);
    }

    public function render(): View
    {
        $cart = app(Cart::class);

        return view('livewire.store.checkout', [
            'cart' => $cart,
            'cities' => self::CITIES,
            'methods' => PaymentMethod::cases(),
        ])->layoutData(['title' => 'Checkout']);
    }
}

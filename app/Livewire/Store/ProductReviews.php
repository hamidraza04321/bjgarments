<?php

namespace App\Livewire\Store;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Star summary, approved reviews and the "write a review" form on a product page. */
class ProductReviews extends Component
{
    #[Locked]
    public int $productId;

    public int $shown = 6;

    public bool $writing = false;

    public bool $sent = false;

    public int $rating = 0;

    public string $name = '';

    public string $phone = '';

    public string $city = '';

    public string $body = '';

    public function mount(Product $product): void
    {
        $this->productId = $product->id;

        // Same details the customer used at checkout on this device.
        $saved = session('checkout.customer', []);
        $this->name = (string) ($saved['customer_name'] ?? '');
        $this->phone = (string) ($saved['phone'] ?? '');
        $this->city = (string) ($saved['city'] ?? '');
    }

    protected function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (! Order::isValidPhone($value)) {
                    $fail('Enter a valid mobile number, e.g. 0300 1234567.');
                }
            }],
            'city' => ['nullable', 'string', 'max:60'],
            'body' => ['required', 'string', 'min:10', 'max:1500'],
        ];
    }

    protected function messages(): array
    {
        return [
            'rating.between' => 'Please tap the stars to rate.',
            'rating.required' => 'Please tap the stars to rate.',
            'body.required' => 'Please tell other customers what you think.',
            'body.min' => 'Please write a little more (at least 10 letters).',
        ];
    }

    public function showMore(): void
    {
        $this->shown += 6;
    }

    public function submit(): void
    {
        abort_unless(config('store.reviews.enabled'), 403);

        $data = $this->validate();
        $phone = Order::normalizePhone($data['phone']);
        $key = 'review:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('body', 'Too many reviews in a short time. Please try again later.');

            return;
        }

        if (Review::query()->where('product_id', $this->productId)->where('phone', $phone)->exists()) {
            $this->addError('body', 'You have already reviewed this product. Thank you!');

            return;
        }

        RateLimiter::hit($key, 3600);

        Review::create([
            'product_id' => $this->productId,
            'customer_id' => Customer::query()->where('phone', $phone)->value('id'),
            'name' => trim($data['name']),
            'phone' => $phone,
            'city' => trim((string) $data['city']) ?: null,
            'rating' => $data['rating'],
            'body' => trim($data['body']),
            'is_verified' => Review::boughtBy($this->productId, $phone),
            'is_approved' => (bool) config('store.reviews.auto_approve'),
            'ip' => request()->ip(),
        ]);

        $this->reset('rating', 'body', 'writing');
        $this->sent = true;
    }

    public function render(): View
    {
        $product = Product::query()->findOrFail($this->productId);
        $approved = $product->reviews()->approved();

        $breakdown = (clone $approved)
            ->selectRaw('rating, count(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        return view('livewire.store.product-reviews', [
            'product' => $product,
            'reviews' => (clone $approved)->orderByDesc('is_verified')->latest()->take($this->shown)->get(),
            'breakdown' => $breakdown,
            'canWrite' => (bool) config('store.reviews.enabled'),
        ]);
    }
}

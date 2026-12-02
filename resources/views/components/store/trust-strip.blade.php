@php
    $freeOver = (int) config('store.shipping.free_over');
    $items = [
        ['icon' => 'heroicon-o-banknotes', 'title' => 'Cash on Delivery', 'text' => 'Pay when your parcel arrives'],
        ['icon' => 'heroicon-o-truck', 'title' => $freeOver > 0 ? 'Free delivery over '.money($freeOver) : 'Nationwide delivery', 'text' => 'Delivered in '.config('store.shipping.delivery_days')],
        ['icon' => 'heroicon-o-shield-check', 'title' => 'Quick, simple ordering', 'text' => 'No account needed to order'],
        ['icon' => 'heroicon-o-chat-bubble-left-right', 'title' => 'Help on WhatsApp', 'text' => 'Real people, quick replies'],
    ];
@endphp
<div {{ $attributes->class('grid grid-cols-2 gap-px overflow-hidden rounded-[var(--radius-card)] border border-line bg-line lg:grid-cols-4') }}>
    @foreach ($items as $item)
        <div class="flex items-start gap-3.5 bg-white p-5 sm:p-6">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-soft text-brand">
                <x-dynamic-component :component="$item['icon']" class="size-5" />
            </span>
            <div>
                <p class="text-sm font-semibold text-ink">{{ $item['title'] }}</p>
                <p class="mt-0.5 text-xs leading-5 text-ink-soft">{{ $item['text'] }}</p>
            </div>
        </div>
    @endforeach
</div>

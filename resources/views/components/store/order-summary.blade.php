@props(['order'])
<div {{ $attributes->class('card overflow-hidden') }}>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-sand/40 px-6 py-4">
        <div>
            <p class="text-xs text-ink-soft">Order number</p>
            <p class="font-semibold tracking-wide">{{ $order->order_number }}</p>
        </div>
        <div class="text-right">
            <p class="text-xs text-ink-soft">Placed on</p>
            <p class="text-sm font-medium">{{ $order->created_at->format('d M Y, g:i a') }}</p>
        </div>
    </div>
    <ul class="divide-y divide-line px-6">
        @foreach ($order->items as $item)
            <li class="flex items-center gap-4 py-4">
                <img src="{{ store_image($item->image) }}" alt="" class="aspect-[4/5] w-14 shrink-0 rounded-lg bg-sand object-cover">
                <div class="min-w-0 flex-1">
                    <p class="line-clamp-1 text-sm font-medium">{{ $item->product_name }}</p>
                    <p class="text-xs text-ink-soft">
                        {{ $item->variant_label ? $item->variant_label.' · ' : '' }}Qty {{ $item->quantity }} × {{ money($item->unit_price) }}
                    </p>
                </div>
                <p class="text-sm font-semibold">{{ money($item->line_total) }}</p>
            </li>
        @endforeach
    </ul>
    <dl class="space-y-2.5 border-t border-line px-6 py-5 text-sm">
        <div class="flex justify-between"><dt class="text-ink-soft">Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
        @if ((float) $order->discount > 0)
            <div class="flex justify-between"><dt class="text-ink-soft">Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</dt><dd class="text-emerald-700">− {{ money($order->discount) }}</dd></div>
        @endif
        <div class="flex justify-between"><dt class="text-ink-soft">Delivery</dt><dd>{{ (float) $order->shipping > 0 ? money($order->shipping) : 'Free' }}</dd></div>
        <div class="flex justify-between border-t border-line pt-3 text-base font-semibold"><dt>Total ({{ $order->payment_method->getLabel() }})</dt><dd>{{ money($order->total) }}</dd></div>
    </dl>
    <div class="grid gap-4 border-t border-line px-6 py-5 text-sm sm:grid-cols-2">
        <div>
            <p class="text-xs font-semibold tracking-wider text-ink-soft uppercase">Deliver to</p>
            <p class="mt-1.5 font-medium">{{ $order->customer_name }}</p>
            <p class="text-ink-soft">{{ $order->address }}, {{ $order->city }}</p>
        </div>
        <div>
            <p class="text-xs font-semibold tracking-wider text-ink-soft uppercase">Contact</p>
            <p class="mt-1.5 font-medium">{{ $order->phone }}</p>
            @if ($order->email)
                <p class="break-all text-ink-soft">{{ $order->email }}</p>
            @endif
        </div>
    </div>
</div>

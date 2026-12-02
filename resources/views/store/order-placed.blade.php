<x-layouts::app title="Order placed">
    <div class="container-x max-w-3xl pt-12 sm:pt-16">
        <div class="animate-fade-up text-center">
            <span class="relative mx-auto flex size-20 items-center justify-center rounded-full bg-emerald-500 text-white shadow-[0_18px_40px_-16px_rgb(16_185_129/0.9)]">
                <x-heroicon-o-check class="size-10" />
                <span class="absolute inset-0 animate-ping rounded-full bg-emerald-400/30 [animation-iteration-count:2]"></span>
            </span>
            <p class="eyebrow mt-8">Order {{ $order->order_number }}</p>
            <h1 class="heading-display mt-3 text-4xl sm:text-5xl">Thank you, {{ \Illuminate\Support\Str::of($order->customer_name)->explode(' ')->first() }}!</h1>
            <p class="mx-auto mt-4 max-w-lg text-[15px] leading-7 text-ink-soft">
                Your order has been placed. We will call you on <span class="font-semibold text-ink">{{ $order->phone }}</span> to confirm it, then send it your way.
                Please keep <span class="font-semibold text-ink">{{ money($order->total) }}</span> ready in cash for the rider.
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @if ($wa = whatsapp_link("Hi! I just placed order {$order->order_number}. Please confirm it."))
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp px-7"><x-store.whatsapp-icon class="size-4.5" /> Confirm on WhatsApp</a>
                @endif
                <a href="{{ route('shop') }}" class="btn btn-outline px-7">Continue shopping</a>
            </div>
        </div>

        <x-store.order-progress :order="$order" class="mt-12" />
        <x-store.order-summary :order="$order" class="mt-6" />

        <p class="mt-6 text-center text-sm text-ink-soft">
            Save your order number. You can check its status any time on
            <a href="{{ route('track-order', ['order' => $order->order_number]) }}" class="font-semibold text-ink underline underline-offset-4">Track order</a>.
        </p>
    </div>
</x-layouts::app>

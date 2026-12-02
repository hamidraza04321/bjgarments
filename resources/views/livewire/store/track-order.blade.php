<div class="container-x max-w-3xl pt-12 sm:pt-16">
    @if ($order)
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Order tracking</p>
                <h1 class="heading-display mt-2 text-4xl">{{ $order->order_number }}</h1>
            </div>
            <button type="button" wire:click="startOver" class="btn btn-outline py-2.5">Track another order</button>
        </div>
        <x-store.order-progress :order="$order" class="mt-8" />
        <x-store.order-summary :order="$order" class="mt-6" />
        @if ($wa = whatsapp_link("Hi! I have a question about my order {$order->order_number}."))
            <p class="mt-6 text-center text-sm text-ink-soft">
                Questions about this order?
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="font-semibold text-ink underline underline-offset-4">Message us on WhatsApp</a>
            </p>
        @endif
    @else
        <div class="text-center">
            <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-brand-soft text-brand">
                <x-heroicon-o-truck class="size-8" />
            </span>
            <h1 class="heading-display mt-6 text-4xl sm:text-5xl">Track your order</h1>
            <p class="mx-auto mt-3 max-w-md text-[15px] text-ink-soft">Enter the order number from your confirmation and the mobile number you ordered with.</p>
        </div>

        <form wire:submit="track" class="card mx-auto mt-10 max-w-lg space-y-5 p-6 sm:p-8" novalidate>
            <div>
                <label for="orderNumber" class="field-label">Order number</label>
                <input id="orderNumber" type="text" wire:model="orderNumber" class="field uppercase placeholder:normal-case" placeholder="e.g. {{ config('store.order_prefix') }}-10001" autocomplete="off">
                @error('orderNumber') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="track-phone" class="field-label">Mobile number</label>
                <input id="track-phone" type="tel" inputmode="tel" wire:model="phone" class="field" placeholder="03XX XXXXXXX" autocomplete="tel">
                @error('phone') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn btn-primary w-full py-3.5" wire:loading.attr="disabled" wire:target="track">
                <span wire:loading.remove wire:target="track">Track order</span>
                <span wire:loading wire:target="track">Looking it up…</span>
            </button>
        </form>
    @endif
</div>

@php
    $lines = $cart->lines();
    $left = $cart->amountForFreeShipping();
@endphp
<div class="container-x pt-10 sm:pt-14">
    <h1 class="heading-display text-4xl sm:text-5xl">Your cart</h1>

    @if ($lines->isEmpty())
        <div class="card mt-8 flex flex-col items-center px-6 py-16 text-center">
            <span class="flex size-20 items-center justify-center rounded-full bg-sand"><x-heroicon-o-shopping-bag class="size-9 text-ink-soft" /></span>
            <h2 class="heading-display mt-6 text-2xl">Your cart is empty</h2>
            <p class="mt-2 text-sm text-ink-soft">Looks like you have not added anything yet.</p>
            <a href="{{ route('shop') }}" class="btn btn-primary mt-8">Start shopping</a>
        </div>

        @if ($suggestions->isNotEmpty())
            <section class="mt-20">
                <x-store.section-heading eyebrow="Popular right now" title="You might like" :link="route('shop')" />
                <div class="grid grid-cols-2 gap-x-4 gap-y-9 sm:gap-x-5 lg:grid-cols-4">
                    @foreach ($suggestions as $product)
                        <x-store.product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif
    @else
        <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_380px] lg:gap-12">
            <div>
                @if ($cart->hasStockProblems())
                    <div class="mb-5 flex gap-3 rounded-2xl border border-brand/20 bg-brand-soft p-4 text-sm text-brand">
                        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0" />
                        Some items have less stock than you wanted. Please update them before checkout.
                    </div>
                @endif

                <ul class="card divide-y divide-line">
                    @foreach ($lines as $line)
                        <li wire:key="cart-{{ $line->key }}" class="flex gap-4 p-4 sm:gap-6 sm:p-6">
                            <a href="{{ route('product', $line->product) }}" class="shrink-0">
                                <img src="{{ store_image($line->image()) }}" alt="{{ $line->product->name }}" class="aspect-[4/5] w-24 rounded-xl bg-sand object-cover sm:w-28">
                            </a>
                            <div class="flex min-w-0 flex-1 flex-col">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <a href="{{ route('product', $line->product) }}" class="line-clamp-2 font-medium hover:text-brand">{{ $line->product->name }}</a>
                                        @if ($line->label())
                                            <p class="mt-1 text-sm text-ink-soft">{{ $line->label() }}</p>
                                        @endif
                                        <p class="mt-1 text-sm text-ink-soft">{{ money($line->unitPrice()) }} each</p>
                                    </div>
                                    <p class="shrink-0 font-semibold">{{ money($line->lineTotal()) }}</p>
                                </div>

                                @if ($line->exceedsStock())
                                    <p class="mt-3 self-start rounded-lg bg-brand-soft px-3 py-2 text-xs text-brand">
                                        {{ $line->available > 0 ? "Only {$line->available} left." : 'This item is sold out.' }}
                                        @if ($line->available > 0)
                                            <button type="button" wire:click="fixQuantity('{{ $line->key }}')" class="ml-1 font-semibold underline">Update to {{ $line->available }}</button>
                                        @endif
                                    </p>
                                @endif

                                <div class="mt-auto flex items-center justify-between pt-4">
                                    <div class="flex items-center rounded-full border border-line bg-white">
                                        <button type="button" wire:click="decrement('{{ $line->key }}')" class="flex size-10 items-center justify-center rounded-full text-ink-soft hover:text-ink disabled:opacity-30" @disabled($line->quantity <= 1) aria-label="Decrease">
                                            <x-heroicon-o-minus class="size-4" />
                                        </button>
                                        <span class="w-8 text-center font-medium">{{ $line->quantity }}</span>
                                        <button type="button" wire:click="increment('{{ $line->key }}')" class="flex size-10 items-center justify-center rounded-full text-ink-soft hover:text-ink" aria-label="Increase">
                                            <x-heroicon-o-plus class="size-4" />
                                        </button>
                                    </div>
                                    <button type="button" wire:click="remove('{{ $line->key }}')" class="flex items-center gap-1.5 text-sm text-ink-soft hover:text-brand">
                                        <x-heroicon-o-trash class="size-4" /> <span class="max-sm:sr-only">Remove</span>
                                    </button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <a href="{{ route('shop') }}" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold hover:text-brand">
                    <x-heroicon-o-arrow-left class="size-4" /> Continue shopping
                </a>
            </div>

            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="card p-6">
                    <h2 class="text-lg font-semibold">Order summary</h2>
                    @if ($left !== null)
                        <div class="mt-4 rounded-xl bg-sand/70 p-3.5 text-xs text-ink-soft">
                            @if ($left > 0)
                                Add <span class="font-semibold text-ink">{{ money($left) }}</span> more for free delivery.
                            @else
                                <span class="font-semibold text-emerald-700">Free delivery unlocked.</span>
                            @endif
                        </div>
                    @endif
                    <dl class="mt-5 space-y-3 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-soft">Subtotal ({{ $cart->count() }} {{ \Illuminate\Support\Str::plural('item', $cart->count()) }})</dt><dd class="font-medium">{{ money($cart->subtotal()) }}</dd></div>
                        @if ($cart->discount() > 0)
                            <div class="flex justify-between"><dt class="text-ink-soft">Discount ({{ $cart->couponCode() }})</dt><dd class="font-medium text-emerald-700">− {{ money($cart->discount()) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt class="text-ink-soft">Delivery</dt><dd class="font-medium">{{ $cart->shipping() > 0 ? money($cart->shipping()) : 'Free' }}</dd></div>
                        <div class="flex justify-between border-t border-line pt-4 text-base font-semibold"><dt>Total</dt><dd>{{ money($cart->total()) }}</dd></div>
                    </dl>
                    <a href="{{ route('checkout') }}" class="btn btn-brand mt-6 w-full py-3.5">Proceed to checkout <x-heroicon-o-arrow-right class="size-4" /></a>
                    <p class="mt-4 flex items-center justify-center gap-2 text-xs text-ink-soft"><x-heroicon-o-banknotes class="size-4" /> Pay with cash when your order arrives</p>
                    @unless ($cart->couponCode())
                        <p class="mt-2 flex items-center justify-center gap-2 text-xs text-ink-soft"><x-heroicon-o-ticket class="size-4" /> Have a discount code? Add it at checkout.</p>
                    @endunless
                </div>
            </aside>
        </div>
    @endif
</div>

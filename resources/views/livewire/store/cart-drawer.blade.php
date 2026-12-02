@php
    $lines = $cart->lines();
    $left = $cart->amountForFreeShipping();
    $freeOver = (int) config('store.shipping.free_over');
@endphp
<div x-data="{ open: false }"
     x-on:open-cart.window="open = true"
     x-on:keydown.escape.window="open = false"
     x-effect="document.documentElement.classList.toggle('overflow-hidden', open)">
    <div x-cloak x-show="open" class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="Your cart">
        <div x-show="open" x-transition.opacity.duration.300ms class="absolute inset-0 bg-ink/50 backdrop-blur-[2px]" x-on:click="open = false"></div>

        <aside x-show="open"
               x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
               x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
               class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-cream shadow-lift">

            {{-- Shown while the cart refreshes after an item is added --}}
            <div wire:loading.flex class="absolute inset-0 z-10 items-center justify-center bg-cream/75 backdrop-blur-[1px]">
                <svg class="size-7 animate-spin text-brand" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-20"/><path d="M22 12a10 10 0 00-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            </div>

            <div class="flex items-center justify-between border-b border-line px-6 py-5">
                <h2 class="heading-display text-2xl">Your cart <span class="ml-1 align-middle font-sans text-sm font-medium text-ink-soft">({{ $cart->count() }})</span></h2>
                <button type="button" class="icon-btn -mr-2" x-on:click="open = false" aria-label="Close cart">
                    <x-heroicon-o-x-mark class="size-6" />
                </button>
            </div>

            @if ($lines->isEmpty())
                <div class="flex flex-1 flex-col items-center justify-center px-8 text-center">
                    <span class="flex size-20 items-center justify-center rounded-full bg-sand">
                        <x-heroicon-o-shopping-bag class="size-9 text-ink-soft" />
                    </span>
                    <p class="heading-display mt-6 text-2xl">Your cart is empty</p>
                    <p class="mt-2 text-sm text-ink-soft">Find something you love and it will show up here.</p>
                    <a href="{{ route('shop') }}" class="btn btn-primary mt-8">Start shopping</a>
                </div>
            @else
                @if ($left !== null)
                    <div class="border-b border-line px-6 py-4">
                        <p class="text-xs text-ink-soft">
                            @if ($left > 0)
                                Add <span class="font-semibold text-ink">{{ money($left) }}</span> more for <span class="font-semibold text-ink">free delivery</span>
                            @else
                                <span class="font-semibold text-emerald-700">You have unlocked free delivery!</span>
                            @endif
                        </p>
                        <div class="mt-2.5 h-1.5 overflow-hidden rounded-full bg-sand">
                            <div class="h-full rounded-full bg-gradient-to-r from-gold to-brand transition-all duration-500" style="width: {{ min(100, round($cart->subtotal() / max(1, $freeOver) * 100)) }}%"></div>
                        </div>
                    </div>
                @endif

                <ul class="flex-1 divide-y divide-line overflow-y-auto px-6">
                    @foreach ($lines as $line)
                        <li wire:key="drawer-{{ $line->key }}" class="flex gap-4 py-5">
                            <a href="{{ route('product', $line->product) }}" class="shrink-0">
                                <img src="{{ store_image($line->image()) }}" alt="{{ $line->product->name }}" class="aspect-[4/5] w-20 rounded-xl bg-sand object-cover">
                            </a>
                            <div class="flex min-w-0 flex-1 flex-col">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <a href="{{ route('product', $line->product) }}" class="line-clamp-2 text-sm font-medium hover:text-brand">{{ $line->product->name }}</a>
                                        @if ($line->label())
                                            <p class="mt-0.5 text-xs text-ink-soft">{{ $line->label() }}</p>
                                        @endif
                                    </div>
                                    <p class="shrink-0 text-sm font-semibold">{{ money($line->lineTotal()) }}</p>
                                </div>

                                @if ($line->exceedsStock())
                                    <p class="mt-2 rounded-lg bg-brand-soft px-2.5 py-1.5 text-xs text-brand">
                                        {{ $line->available > 0 ? "Only {$line->available} left." : 'Sold out.' }}
                                        @if ($line->available > 0)
                                            <button type="button" wire:click="fixQuantity('{{ $line->key }}')" class="font-semibold underline">Update</button>
                                        @endif
                                    </p>
                                @endif

                                <div class="mt-auto flex items-center justify-between pt-3">
                                    <div class="flex items-center rounded-full border border-line bg-white">
                                        <button type="button" wire:click="decrement('{{ $line->key }}')" class="flex size-8 items-center justify-center rounded-full text-ink-soft hover:text-ink disabled:opacity-30" @disabled($line->quantity <= 1) aria-label="Decrease">
                                            <x-heroicon-o-minus class="size-3.5" />
                                        </button>
                                        <span class="w-7 text-center text-sm font-medium">{{ $line->quantity }}</span>
                                        <button type="button" wire:click="increment('{{ $line->key }}')" class="flex size-8 items-center justify-center rounded-full text-ink-soft hover:text-ink" aria-label="Increase">
                                            <x-heroicon-o-plus class="size-3.5" />
                                        </button>
                                    </div>
                                    <button type="button" wire:click="remove('{{ $line->key }}')" class="text-xs font-medium text-ink-soft underline-offset-4 hover:text-brand hover:underline">Remove</button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="border-t border-line bg-white px-6 pt-5 pb-6">
                    <div class="space-y-1.5 text-sm">
                        <div class="flex justify-between text-ink-soft"><span>Subtotal</span><span class="font-medium text-ink">{{ money($cart->subtotal()) }}</span></div>
                        <div class="flex justify-between text-ink-soft"><span>Delivery</span><span class="font-medium text-ink">{{ $cart->shipping() > 0 ? money($cart->shipping()) : 'Free' }}</span></div>
                        <div class="flex justify-between pt-2 text-base font-semibold"><span>Total</span><span>{{ money($cart->total()) }}</span></div>
                    </div>
                    <a href="{{ route('checkout') }}" class="btn btn-brand mt-5 w-full py-3.5">
                        Checkout · Cash on Delivery <x-heroicon-o-arrow-right class="size-4" />
                    </a>
                    <a href="{{ route('cart') }}" class="mt-3 block text-center text-xs font-semibold text-ink-soft hover:text-ink">View full cart</a>
                </div>
            @endif
        </aside>
    </div>
</div>

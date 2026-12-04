@php $lines = $cart->lines(); @endphp
<div class="container-x pt-10 sm:pt-14">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">Almost done</p>
            <h1 class="heading-display mt-2 text-4xl sm:text-5xl">Checkout</h1>
        </div>
        <ol class="flex items-center gap-2 text-xs font-medium text-ink-soft max-sm:hidden">
            <li class="flex items-center gap-2"><span class="flex size-6 items-center justify-center rounded-full bg-ink text-white"><x-heroicon-o-check class="size-3.5" /></span> Cart</li>
            <li class="h-px w-8 bg-line"></li>
            <li class="flex items-center gap-2 text-ink"><span class="flex size-6 items-center justify-center rounded-full bg-brand text-white">2</span> Details</li>
            <li class="h-px w-8 bg-line"></li>
            <li class="flex items-center gap-2"><span class="flex size-6 items-center justify-center rounded-full border border-line bg-white">3</span> Done</li>
        </ol>
    </div>

    <form wire:submit="placeOrder" class="mt-8 grid gap-8 lg:grid-cols-[1fr_400px] lg:gap-12" novalidate>
        <div class="space-y-6">
            @error('order')
                <div class="flex gap-3 rounded-2xl border border-brand/20 bg-brand-soft p-4 text-sm text-brand" role="alert">
                    <x-heroicon-o-exclamation-triangle class="size-5 shrink-0" />
                    <div>
                        {{ $message }}
                        <a href="{{ route('cart') }}" class="mt-1 block font-semibold underline">Go to cart</a>
                    </div>
                </div>
            @enderror

            {{-- Contact --}}
            <section class="card p-6 sm:p-8">
                <h2 class="flex items-center gap-3 text-lg font-semibold">
                    <span class="flex size-8 items-center justify-center rounded-full bg-sand text-sm">1</span> Your details
                </h2>
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="customer_name" class="field-label">Full name</label>
                        <input id="customer_name" type="text" wire:model.blur="customer_name" autocomplete="name" class="field" placeholder="e.g. Ayesha Khan" @error('customer_name') aria-invalid="true" @enderror>
                        @error('customer_name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="phone" class="field-label">Mobile number</label>
                        <input id="phone" type="tel" inputmode="tel" wire:model.blur="phone" autocomplete="tel" class="field" placeholder="03XX XXXXXXX" @error('phone') aria-invalid="true" @enderror>
                        @error('phone')
                            <p class="field-error">{{ $message }}</p>
                        @else
                            <p class="mt-1.5 text-xs text-ink-soft">We will call this number to confirm your order.</p>
                        @enderror
                    </div>
                    <div>
                        <label for="email" class="field-label">Email <span class="font-normal text-ink-soft">(optional)</span></label>
                        <input id="email" type="email" wire:model.blur="email" autocomplete="email" class="field" placeholder="you@example.com">
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- Address --}}
            <section class="card p-6 sm:p-8">
                <h2 class="flex items-center gap-3 text-lg font-semibold">
                    <span class="flex size-8 items-center justify-center rounded-full bg-sand text-sm">2</span> Delivery address
                </h2>
                <div class="mt-6 grid gap-5">
                    <div>
                        <label for="city" class="field-label">City</label>
                        <input id="city" type="text" list="cities" wire:model.blur="city" autocomplete="address-level2" class="field" placeholder="Start typing your city" @error('city') aria-invalid="true" @enderror>
                        <datalist id="cities">
                            @foreach ($cities as $name)
                                <option value="{{ $name }}"></option>
                            @endforeach
                        </datalist>
                        @error('city') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="address" class="field-label">Full address</label>
                        <textarea id="address" rows="3" wire:model.blur="address" autocomplete="street-address" class="field resize-none" placeholder="House no., street, area, nearby landmark" @error('address') aria-invalid="true" @enderror></textarea>
                        @error('address') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="notes" class="field-label">Order notes <span class="font-normal text-ink-soft">(optional)</span></label>
                        <textarea id="notes" rows="2" wire:model.blur="notes" class="field resize-none" placeholder="e.g. Call before delivery"></textarea>
                    </div>
                </div>
            </section>

            {{-- Payment --}}
            <section class="card p-6 sm:p-8">
                <h2 class="flex items-center gap-3 text-lg font-semibold">
                    <span class="flex size-8 items-center justify-center rounded-full bg-sand text-sm">3</span> Payment
                </h2>
                <div class="mt-6 space-y-3">
                    @foreach ($methods as $method)
                        <label class="flex cursor-pointer items-center gap-4 rounded-2xl border-2 p-4 transition has-[:checked]:border-ink has-[:checked]:bg-sand/40 border-line">
                            <input type="radio" wire:model="payment" value="{{ $method->value }}" class="size-4 accent-ink">
                            <span class="flex size-11 items-center justify-center rounded-xl bg-white text-brand shadow-soft"><x-heroicon-o-banknotes class="size-5" /></span>
                            <span>
                                <span class="block text-sm font-semibold">{{ $method->getLabel() }}</span>
                                <span class="block text-xs text-ink-soft">{{ $method->description() }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Summary --}}
        <aside class="lg:sticky lg:top-28 lg:self-start">
            <div class="card overflow-hidden">
                <div class="border-b border-line p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold">Your order</h2>
                        <a href="{{ route('cart') }}" class="text-xs font-semibold text-ink-soft hover:text-ink">Edit cart</a>
                    </div>
                    <ul class="mt-5 max-h-80 space-y-4 overflow-y-auto pr-1">
                        @foreach ($lines as $line)
                            <li wire:key="sum-{{ $line->key }}" class="flex items-center gap-3.5">
                                <div class="relative shrink-0">
                                    <img src="{{ store_image($line->image()) }}" alt="" class="aspect-[4/5] w-14 rounded-lg bg-sand object-cover">
                                    <span class="absolute -top-2 -right-2 flex size-5 items-center justify-center rounded-full bg-ink text-[10px] font-bold text-white">{{ $line->quantity }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-1 text-sm font-medium">{{ $line->product->name }}</p>
                                    @if ($line->label())
                                        <p class="text-xs text-ink-soft">{{ $line->label() }}</p>
                                    @endif
                                    @if ($line->exceedsStock())
                                        <p class="text-xs font-medium text-brand">{{ $line->available > 0 ? "Only {$line->available} left" : 'Sold out' }}</p>
                                    @endif
                                </div>
                                <p class="text-sm font-semibold">{{ money($line->lineTotal()) }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
                {{-- Discount code --}}
                <div class="border-b border-line px-6 py-5">
                    @if ($cart->couponCode())
                        @php $problem = $cart->couponProblem(); @endphp
                        <div @class([
                            'flex items-center justify-between gap-3 rounded-xl border border-dashed px-4 py-3',
                            'border-emerald-300 bg-emerald-50' => ! $problem,
                            'border-brand/40 bg-brand-soft' => $problem,
                        ])>
                            <div class="min-w-0">
                                <p @class(['flex items-center gap-2 text-sm font-semibold tracking-wide', 'text-emerald-800' => ! $problem, 'text-brand' => $problem])>
                                    <x-heroicon-o-ticket class="size-4 shrink-0" /> {{ $cart->couponCode() }}
                                </p>
                                <p @class(['mt-0.5 text-xs', 'text-emerald-700' => ! $problem, 'text-brand' => $problem])>
                                    {{ $problem ?: $cart->coupon()->summary().' applied' }}
                                </p>
                            </div>
                            <button type="button" wire:click="removeCoupon" class="shrink-0 text-xs font-semibold text-ink-soft underline-offset-4 hover:text-brand hover:underline">Remove</button>
                        </div>
                    @else
                        <div x-data="{ open: @js($errors->has('couponCode')) }">
                            <button type="button" x-show="! open" @click="open = true; $nextTick(() => $refs.code.focus())"
                                    class="flex items-center gap-2 text-sm font-medium text-ink-soft transition hover:text-ink">
                                <x-heroicon-o-ticket class="size-4" /> Have a discount code?
                            </button>
                            <div x-show="open" x-cloak>
                                <label for="coupon" class="text-xs font-semibold tracking-wider text-ink-soft uppercase">Discount code</label>
                                <div class="mt-2 flex gap-2">
                                    <input x-ref="code" id="coupon" type="text" wire:model="couponCode" wire:keydown.enter.prevent="applyCoupon"
                                           class="field min-w-0 flex-1 uppercase placeholder:normal-case" placeholder="Enter code" autocomplete="off" maxlength="40">
                                    <button type="button" wire:click="applyCoupon" wire:loading.attr="disabled" wire:target="applyCoupon" class="btn btn-primary shrink-0 px-5">
                                        Apply
                                    </button>
                                </div>
                            </div>
                            @error('couponCode')
                                <p class="mt-2 text-xs font-medium text-brand">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                </div>
                <dl class="space-y-3 p-6 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-soft">Subtotal</dt><dd class="font-medium">{{ money($cart->subtotal()) }}</dd></div>
                    @if ($cart->discount() > 0)
                        <div class="flex justify-between"><dt class="text-ink-soft">Discount ({{ $cart->couponCode() }})</dt><dd class="font-medium text-emerald-700">− {{ money($cart->discount()) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-ink-soft">Delivery</dt><dd class="font-medium">{{ $cart->shipping() > 0 ? money($cart->shipping()) : 'Free' }}</dd></div>
                    <div class="flex items-baseline justify-between border-t border-line pt-4"><dt class="font-semibold">Total to pay on delivery</dt><dd class="text-xl font-semibold">{{ money($cart->total()) }}</dd></div>
                </dl>
                <div class="px-6 pb-6">
                    <button type="submit" class="btn btn-brand w-full py-4 text-base" wire:loading.attr="disabled" wire:target="placeOrder" @disabled($lines->isEmpty())>
                        <span wire:loading.remove wire:target="placeOrder" class="flex items-center gap-2">Place order <x-heroicon-o-arrow-right class="size-4" /></span>
                        <span wire:loading wire:target="placeOrder" class="flex items-center gap-2">
                            <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 00-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                            Placing your order…
                        </span>
                    </button>
                    <p class="mt-4 text-center text-xs leading-5 text-ink-soft">No advance payment. You pay {{ money($cart->total()) }} in cash when your parcel arrives.</p>
                </div>
            </div>
        </aside>
    </form>
</div>

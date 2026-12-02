<div x-data="productPicker(@js($picker))" class="mt-5">
    {{-- Price --}}
    <div class="flex flex-wrap items-baseline gap-3">
        <span class="text-[1.75rem] font-semibold" :class="compare && compare > price() ? 'text-brand' : 'text-ink'" x-text="money(price())">{{ money($picker['price']) }}</span>
        <template x-if="compare && compare > price()">
            <span class="flex items-center gap-2">
                <span class="text-base text-ink-soft line-through" x-text="money(compare)"></span>
                <span class="badge bg-brand-soft text-brand" x-text="'Save ' + money(compare - price())"></span>
            </span>
        </template>
    </div>
    <p class="mt-1 text-xs text-ink-soft">Cash on Delivery · Delivery {{ money(config('store.shipping.flat_rate')) }}@if ((int) config('store.shipping.free_over') > 0), free over {{ money(config('store.shipping.free_over')) }}@endif</p>

    {{-- Sizes --}}
    <template x-if="sizes.length">
        <fieldset class="mt-8">
            <legend class="flex w-full items-center justify-between text-sm">
                <span class="font-semibold">Size <span class="ml-1 font-normal text-ink-soft" x-text="sizeName()"></span></span>
                @if ($product->size_chart)
                    <button type="button" x-on:click="$dispatch('open-size-chart')" class="text-xs font-medium text-ink-soft underline underline-offset-4 hover:text-ink">Size guide</button>
                @endif
            </legend>
            <div class="mt-3 flex flex-wrap gap-2">
                <template x-for="s in sizes" :key="s.id">
                    <button type="button" x-on:click="pickSize(s.id)"
                            class="relative min-w-14 rounded-xl border px-4 py-3 text-sm font-medium transition"
                            :class="{
                                'border-ink bg-ink text-white': size === s.id,
                                'border-line bg-white hover:border-ink': size !== s.id && inStock('size', s.id),
                                'border-line bg-white/60 text-ink-soft/50': size !== s.id && !inStock('size', s.id),
                            }"
                            :aria-pressed="size === s.id">
                        <span x-text="s.name"></span>
                        <span x-show="!inStock('size', s.id)" class="pointer-events-none absolute inset-0 overflow-hidden rounded-xl">
                            <span class="absolute top-1/2 left-1/2 h-px w-[140%] -translate-x-1/2 -rotate-[24deg] bg-current opacity-40"></span>
                        </span>
                    </button>
                </template>
            </div>
        </fieldset>
    </template>

    {{-- Colours --}}
    <template x-if="colors.length">
        <fieldset class="mt-7">
            <legend class="text-sm font-semibold">Colour <span class="ml-1 font-normal text-ink-soft" x-text="colorName()"></span></legend>
            <div class="mt-3 flex flex-wrap gap-2.5">
                <template x-for="c in colors" :key="c.id">
                    <button type="button" x-on:click="pickColor(c.id)" :title="c.name" :aria-label="c.name" :aria-pressed="color === c.id"
                            class="relative size-11 rounded-full p-1 ring-2 transition"
                            :class="color === c.id ? 'ring-ink' : 'ring-transparent hover:ring-line'">
                        <span class="block size-full rounded-full border border-ink/10" :style="'background:' + (c.hex || '#ddd')"></span>
                        <span x-show="!inStock('color', c.id)" class="absolute inset-1 flex items-center justify-center rounded-full bg-white/60">
                            <span class="h-px w-full -rotate-45 bg-ink/50"></span>
                        </span>
                    </button>
                </template>
            </div>
        </fieldset>
    </template>

    {{-- Stock note --}}
    <div class="mt-6 min-h-6 text-sm">
        <template x-if="hasVariants && !complete()">
            <p class="text-ink-soft" x-text="'Choose ' + missing() + ' to see availability'"></p>
        </template>
        <template x-if="(!hasVariants || complete()) && max() === 0">
            <p class="flex items-center gap-2 font-medium text-brand"><span class="size-2 rounded-full bg-brand"></span> <span x-text="hasVariants && !variant() ? 'Not available in this combination' : 'Sold out'"></span></p>
        </template>
        <template x-if="(!hasVariants || complete()) && max() > 0 && tracked && max() <= lowAt">
            <p class="flex items-center gap-2 font-medium text-amber-700"><span class="size-2 animate-pulse rounded-full bg-amber-500"></span> <span x-text="'Hurry, only ' + max() + ' left'"></span></p>
        </template>
        <template x-if="(!hasVariants || complete()) && max() > 0 && !(tracked && max() <= lowAt)">
            <p class="flex items-center gap-2 font-medium text-emerald-700"><span class="size-2 rounded-full bg-emerald-500"></span> In stock, ready to ship</p>
        </template>
    </div>

    {{-- Quantity + buttons --}}
    <div class="mt-5 flex flex-wrap gap-3">
        <div class="flex items-center rounded-full border border-line bg-white">
            <button type="button" x-on:click="qty = Math.max(1, qty - 1)" class="flex size-12 items-center justify-center rounded-full text-ink-soft hover:text-ink disabled:opacity-30" :disabled="qty <= 1" aria-label="Decrease quantity">
                <x-heroicon-o-minus class="size-4" />
            </button>
            <span class="w-8 text-center font-semibold" x-text="qty">1</span>
            <button type="button" x-on:click="qty = Math.min(Math.max(1, max()), qty + 1)" class="flex size-12 items-center justify-center rounded-full text-ink-soft hover:text-ink disabled:opacity-30" :disabled="qty >= max()" aria-label="Increase quantity">
                <x-heroicon-o-plus class="size-4" />
            </button>
        </div>
        <button type="button" x-on:click="submit(false)" wire:loading.attr="disabled" wire:target="add"
                class="btn btn-primary flex-1 py-3.5" :disabled="(!hasVariants || complete()) && max() === 0">
            <span wire:loading.remove wire:target="add" class="flex items-center gap-2"><x-heroicon-o-shopping-bag class="size-4.5" /> Add to cart</span>
            <span wire:loading wire:target="add">Adding…</span>
        </button>
    </div>
    <button type="button" x-on:click="submit(true)" wire:loading.attr="disabled" wire:target="add"
            class="btn btn-brand mt-3 w-full py-3.5" :disabled="(!hasVariants || complete()) && max() === 0">
        Buy now · Cash on Delivery
    </button>
    <p x-show="error" x-text="error" x-transition class="field-error text-center text-sm"></p>

    <template x-if="whatsapp">
        <a :href="whatsappLink()" target="_blank" rel="noopener"
           class="mt-3 flex w-full items-center justify-center gap-2 rounded-full border border-whatsapp/40 bg-whatsapp/5 py-3.5 text-sm font-semibold text-[#128c4b] transition hover:bg-whatsapp/10">
            <x-store.whatsapp-icon class="size-4.5" /> Order on WhatsApp
        </a>
    </template>

    {{-- Size chart modal --}}
    @if ($product->size_chart)
        <div x-data="{ open: false }" x-on:open-size-chart.window="open = true" x-on:keydown.escape.window="open = false">
            <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-[55] flex items-center justify-center bg-ink/60 p-4" x-on:click.self="open = false">
                <div class="relative max-h-[90vh] w-full max-w-2xl overflow-auto rounded-2xl bg-white p-4 shadow-lift">
                    <button type="button" x-on:click="open = false" class="icon-btn absolute top-2 right-2 bg-white" aria-label="Close"><x-heroicon-o-x-mark class="size-5" /></button>
                    <img src="{{ store_image($product->size_chart) }}" alt="Size chart" class="w-full rounded-lg">
                </div>
            </div>
        </div>
    @endif
</div>


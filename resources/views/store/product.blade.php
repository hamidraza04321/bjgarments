@php
    $images = collect($product->images ?? [])->map(fn ($path) => store_image($path))->values();
    if ($images->isEmpty()) {
        $images = collect([store_image(null)]);
    }
    $category = $product->category;
@endphp
<x-layouts::app :title="$product->meta_title ?: $product->name"
                :description="$product->meta_description ?: ($product->short_description ?: strip_tags((string) $product->description))"
                :image="$images->first()">
    <x-slot:head>
        <meta property="product:price:amount" content="{{ (float) $product->price }}">
        <meta property="product:price:currency" content="PKR">
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'image' => $images->all(),
            'description' => \Illuminate\Support\Str::limit(strip_tags((string) ($product->short_description ?: $product->description)), 300),
            'sku' => $product->sku,
            'brand' => ['@type' => 'Brand', 'name' => \App\Support\Brand::name()],
            'offers' => [
                '@type' => 'Offer',
                'url' => route('product', $product),
                'priceCurrency' => 'PKR',
                'price' => (float) $product->price,
                'availability' => $product->stockStatus() === \App\Models\Product::STOCK_OUT ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    </x-slot:head>

    <div class="container-x pt-6 sm:pt-8">
        {{-- Breadcrumb --}}
        <nav class="flex flex-wrap items-center gap-1.5 text-xs text-ink-soft" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-ink">Home</a>
            <x-heroicon-o-chevron-right class="size-3 opacity-50" />
            @if ($category?->parent)
                <a href="{{ route('category', $category->parent) }}" class="hover:text-ink">{{ $category->parent->name }}</a>
                <x-heroicon-o-chevron-right class="size-3 opacity-50" />
            @endif
            @if ($category)
                <a href="{{ route('category', $category) }}" class="hover:text-ink">{{ $category->name }}</a>
                <x-heroicon-o-chevron-right class="size-3 opacity-50" />
            @endif
            <span class="line-clamp-1 text-ink">{{ $product->name }}</span>
        </nav>

        <div class="mt-6 grid gap-10 lg:grid-cols-[1.1fr_1fr] lg:gap-14">
            {{-- Gallery --}}
            <div x-data="{ active: 0, images: @js($images), zoom: false }" class="lg:sticky lg:top-28 lg:self-start">
                <div class="flex flex-col-reverse gap-3 sm:flex-row">
                    @if ($images->count() > 1)
                        <div class="no-scrollbar flex gap-3 overflow-x-auto sm:max-h-[640px] sm:w-20 sm:flex-col sm:overflow-y-auto">
                            <template x-for="(src, i) in images" :key="i">
                                <button type="button" x-on:click="active = i"
                                        class="aspect-[4/5] w-16 shrink-0 overflow-hidden rounded-xl bg-sand ring-2 ring-offset-2 ring-offset-cream transition sm:w-full"
                                        :class="active === i ? 'ring-ink' : 'ring-transparent opacity-70 hover:opacity-100'"
                                        :aria-label="'Show picture ' + (i + 1)">
                                    <img :src="src" alt="" class="size-full object-cover">
                                </button>
                            </template>
                        </div>
                    @endif

                    <div class="relative flex-1 overflow-hidden rounded-[1.6rem] bg-sand"
                         x-on:touchstart="$el._x = $event.touches[0].clientX"
                         x-on:touchend="const d = $event.changedTouches[0].clientX - $el._x; if (Math.abs(d) > 40) active = (active + (d < 0 ? 1 : -1) + images.length) % images.length">
                        <template x-for="(src, i) in images" :key="i">
                            <img :src="src" alt="{{ $product->name }}" x-show="active === i"
                                 x-transition:enter="transition duration-500" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                                 class="aspect-[4/5] w-full object-cover">
                        </template>
                        <noscript><img src="{{ $images->first() }}" alt="{{ $product->name }}" class="aspect-[4/5] w-full object-cover"></noscript>

                        @if ($product->discountPercent())
                            <span class="badge absolute top-4 left-4 bg-brand px-3 py-1.5 text-white">Save {{ $product->discountPercent() }}%</span>
                        @endif

                        @if ($images->count() > 1)
                            <div class="absolute inset-x-0 bottom-4 flex justify-center gap-1.5 sm:hidden">
                                <template x-for="(src, i) in images" :key="i">
                                    <span class="h-1.5 rounded-full bg-white transition-all" :class="active === i ? 'w-5' : 'w-1.5 opacity-60'"></span>
                                </template>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Details --}}
            <div class="lg:pt-2">
                @if ($category)
                    <a href="{{ route('category', $category) }}" class="eyebrow hover:text-brand-dark">{{ $category->name }}</a>
                @endif
                <h1 class="heading-display mt-3 text-3xl leading-tight sm:text-[2.6rem]">{{ $product->name }}</h1>
                @if ($product->rating_count > 0)
                    <a href="#reviews" class="mt-3 inline-flex items-center gap-2 text-sm text-ink-soft hover:text-ink">
                        <x-store.stars :rating="$product->rating_avg" />
                        <span class="font-semibold text-ink">{{ number_format($product->rating_avg, 1) }}</span>
                        <span class="underline-offset-4 hover:underline">{{ $product->rating_count }} {{ str('review')->plural($product->rating_count) }}</span>
                    </a>
                @endif

                <livewire:store.add-to-cart :product="$product" />

                @if ($product->short_description)
                    <p class="mt-8 border-t border-line pt-8 text-[15px] leading-7 text-ink-soft">{{ $product->short_description }}</p>
                @endif

                {{-- Info tabs --}}
                <div x-data="{ tab: '{{ $product->description ? 'details' : 'delivery' }}' }" class="mt-8 border-t border-line pt-6">
                    <div class="flex gap-6 border-b border-line text-sm font-medium" role="tablist">
                        @if ($product->description)
                            <button type="button" role="tab" x-on:click="tab = 'details'" class="-mb-px border-b-2 pb-3 transition" :class="tab === 'details' ? 'border-ink text-ink' : 'border-transparent text-ink-soft hover:text-ink'">Details</button>
                        @endif
                        @if ($product->size_chart)
                            <button type="button" role="tab" x-on:click="tab = 'size'" class="-mb-px border-b-2 pb-3 transition" :class="tab === 'size' ? 'border-ink text-ink' : 'border-transparent text-ink-soft hover:text-ink'">Size chart</button>
                        @endif
                        <button type="button" role="tab" x-on:click="tab = 'delivery'" class="-mb-px border-b-2 pb-3 transition" :class="tab === 'delivery' ? 'border-ink text-ink' : 'border-transparent text-ink-soft hover:text-ink'">Delivery & payment</button>
                    </div>
                    <div class="pt-5">
                        @if ($product->description)
                            <div x-show="tab === 'details'" class="prose-store">{!! str($product->description)->sanitizeHtml() !!}</div>
                        @endif
                        @if ($product->size_chart)
                            <div x-show="tab === 'size'" x-cloak>
                                <img src="{{ store_image($product->size_chart) }}" alt="Size chart for {{ $product->name }}" class="w-full rounded-xl border border-line bg-white" loading="lazy">
                            </div>
                        @endif
                        <div x-show="tab === 'delivery'" @if ($product->description) x-cloak @endif class="space-y-4 text-sm text-ink-soft">
                            <p class="flex gap-3"><x-heroicon-o-truck class="size-5 shrink-0 text-brand" /><span><strong class="font-semibold text-ink">Delivery in {{ config('store.shipping.delivery_days') }}</strong> anywhere in Pakistan. Delivery charge {{ money(config('store.shipping.flat_rate')) }}@if ((int) config('store.shipping.free_over') > 0), free on orders over {{ money(config('store.shipping.free_over')) }}@endif.</span></p>
                            <p class="flex gap-3"><x-heroicon-o-banknotes class="size-5 shrink-0 text-brand" /><span><strong class="font-semibold text-ink">Cash on Delivery.</strong> Pay the rider when your parcel arrives. No advance payment.</span></p>
                            <p class="flex gap-3"><x-heroicon-o-phone class="size-5 shrink-0 text-brand" /><span><strong class="font-semibold text-ink">We confirm every order</strong> with a quick call or WhatsApp message before dispatch.</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (config('store.reviews.enabled') || $product->rating_count > 0)
        <livewire:store.product-reviews :product="$product" />
    @endif

    @if ($related->isNotEmpty())
        <section class="container-x mt-24">
            <x-store.section-heading eyebrow="You may also like" title="Complete the look" :link="$category ? route('category', $category) : route('shop')" />
            <div class="grid grid-cols-2 gap-x-4 gap-y-9 sm:gap-x-5 lg:grid-cols-4">
                @foreach ($related as $item)
                    <x-store.product-card :product="$item" />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts::app>

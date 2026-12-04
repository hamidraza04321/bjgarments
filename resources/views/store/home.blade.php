<x-layouts::app :description="$hero?->meta_description ?: config('store.tagline')" :image="store_image($banners->first()?->image ?? $heroProducts->first()?->mainImage())">

    @if ($banners->isNotEmpty())
        <x-store.banner-slider :banners="$banners" />
    @else
    {{-- Hero --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute -top-40 -right-40 size-[38rem] rounded-full bg-brand/5 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-48 -left-32 size-[30rem] rounded-full bg-gold/10 blur-3xl"></div>

        <div class="container-x relative grid items-center gap-12 py-12 sm:py-16 lg:grid-cols-[1.05fr_1fr] lg:gap-16 lg:py-20">
            <div class="animate-fade-up">
                <p class="eyebrow flex items-center gap-3">
                    <span class="h-px w-8 bg-brand"></span>
                    {{ $hero ? 'Now live · '.$hero->name : 'New season' }}
                </p>
                <h1 class="heading-display mt-5 text-[2.6rem] leading-[1.05] sm:text-6xl lg:text-[4.2rem]">
                    @if ($hero)
                        {{ $hero->name }}
                    @else
                        Style for the <em class="text-brand">whole family</em>
                    @endif
                </h1>
                <p class="mt-6 max-w-lg text-base leading-7 text-ink-soft sm:text-lg">
                    {{ $hero?->description ?: config('store.tagline').'. Order online in a minute and pay cash when it reaches your door.' }}
                </p>
                <div class="mt-9 flex flex-wrap items-center gap-3">
                    <a href="{{ $hero ? route('collection', $hero) : route('shop') }}" class="btn btn-brand px-8 py-3.5">
                        {{ $hero ? 'Shop the collection' : 'Start shopping' }}
                        <x-heroicon-o-arrow-right class="size-4" />
                    </a>
                    <a href="{{ route('shop') }}" class="btn btn-outline px-8 py-3.5">Browse everything</a>
                </div>
                <dl class="mt-12 grid max-w-md grid-cols-3 gap-6 border-t border-line pt-6">
                    <div>
                        <dt class="text-xs text-ink-soft">Payment</dt>
                        <dd class="mt-1 text-sm font-semibold">Cash on Delivery</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-soft">Delivery</dt>
                        <dd class="mt-1 text-sm font-semibold">{{ config('store.shipping.delivery_days') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-ink-soft">Ships to</dt>
                        <dd class="mt-1 text-sm font-semibold">All Pakistan</dd>
                    </div>
                </dl>
            </div>

            @if ($heroProducts->isNotEmpty())
                @php [$main, $second, $third] = [$heroProducts->get(0), $heroProducts->get(1), $heroProducts->get(2)]; @endphp
                <div class="relative grid grid-cols-[1.35fr_1fr] gap-3 sm:gap-4">
                    <a href="{{ route('product', $main) }}" class="group relative row-span-2 overflow-hidden rounded-[1.6rem] bg-sand shadow-lift">
                        <img src="{{ $hero?->banner ? store_image($hero->banner) : store_image($main->mainImage()) }}" alt="{{ $main->name }}"
                             class="aspect-[4/5.4] size-full object-cover transition duration-700 group-hover:scale-105" fetchpriority="high">
                        <div class="absolute inset-x-3 bottom-3 rounded-2xl bg-white/90 p-3.5 shadow-soft backdrop-blur sm:inset-x-4 sm:bottom-4">
                            <p class="line-clamp-1 text-sm font-semibold">{{ $main->name }}</p>
                            <p class="mt-0.5 flex items-center gap-2 text-sm">
                                <span class="font-semibold text-brand">{{ money($main->price) }}</span>
                                @if ($main->discountPercent())
                                    <span class="text-xs text-ink-soft line-through">{{ money($main->compare_at_price) }}</span>
                                @endif
                            </p>
                        </div>
                    </a>
                    @foreach ([$second, $third] as $item)
                        @if ($item)
                            <a href="{{ route('product', $item) }}" class="group overflow-hidden rounded-[1.4rem] bg-sand shadow-soft">
                                <img src="{{ store_image($item->mainImage()) }}" alt="{{ $item->name }}" class="aspect-[4/5] size-full object-cover transition duration-700 group-hover:scale-105">
                            </a>
                        @endif
                    @endforeach
                    <div class="absolute -top-4 -left-4 hidden rotate-[-8deg] rounded-full bg-gold px-5 py-5 text-center text-white shadow-lift sm:block">
                        <p class="font-display text-xs italic">Cash on</p>
                        <p class="text-[11px] font-bold tracking-wider uppercase">Delivery</p>
                    </div>
                </div>
            @endif
        </div>
    </section>
    @endif

    <div @class(["container-x", "mt-5 sm:mt-8" => $banners->isNotEmpty()])>
        <x-store.trust-strip />
    </div>

    {{-- Categories --}}
    @if ($categories->isNotEmpty())
        <section class="container-x mt-20 sm:mt-24">
            <x-store.section-heading eyebrow="Shop by category" title="Find your fit" :link="route('shop')" link-label="Shop all" />
            <div @class([
                'grid gap-4 sm:gap-5',
                'grid-cols-2 lg:grid-cols-3' => $categories->count() === 3,
                'grid-cols-2 lg:grid-cols-4' => $categories->count() !== 3,
            ])>
                @foreach ($categories as $category)
                    <a href="{{ route('category', $category) }}"
                       @class(['group relative overflow-hidden rounded-[1.4rem] bg-sand', 'col-span-2 lg:col-span-1' => $loop->first && $categories->count() === 3])>
                        <img src="{{ store_image($category->cover) }}" alt="{{ $category->name }}" loading="lazy"
                             @class(['w-full object-cover transition duration-700 group-hover:scale-105', 'aspect-[16/10] lg:aspect-[4/5]' => $loop->first && $categories->count() === 3, 'aspect-[4/5]' => ! ($loop->first && $categories->count() === 3)])>
                        <div class="absolute inset-0 bg-gradient-to-t from-ink/75 via-ink/10 to-transparent"></div>
                        <div class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-3 p-5 sm:p-6">
                            <div>
                                <h3 class="font-display text-2xl font-semibold text-white sm:text-3xl">{{ $category->name }}</h3>
                                <p class="mt-1 text-xs text-white/75">{{ $category->products_total }} {{ \Illuminate\Support\Str::plural('style', $category->products_total) }}</p>
                            </div>
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white text-ink transition duration-300 group-hover:bg-brand group-hover:text-white">
                                <x-heroicon-o-arrow-right class="size-4 transition group-hover:-rotate-45" />
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- New arrivals --}}
    @if ($newArrivals->isNotEmpty())
        <section class="container-x mt-20 sm:mt-24">
            <x-store.section-heading eyebrow="Just in" title="New arrivals" :link="route('shop', ['sort' => 'newest'])" />
            <div class="grid grid-cols-2 gap-x-4 gap-y-9 sm:gap-x-5 lg:grid-cols-4">
                @foreach ($newArrivals as $product)
                    <x-store.product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Collections --}}
    @if ($collections->isNotEmpty())
        <section class="container-x mt-20 sm:mt-24">
            <div @class(['grid gap-5', 'lg:grid-cols-2' => $collections->count() > 1])>
                @foreach ($collections as $collection)
                    <a href="{{ route('collection', $collection) }}"
                       @class([
                           'group relative isolate flex flex-col justify-between overflow-hidden rounded-[1.6rem] p-7 sm:p-10',
                           'bg-ink text-white' => $loop->odd,
                           'bg-sand text-ink' => $loop->even,
                       ])>
                        <div class="max-w-sm">
                            <p @class(['text-[11px] font-semibold tracking-[0.22em] uppercase', 'text-gold' => $loop->odd, 'text-brand' => $loop->even])>
                                Collection · {{ $collection->products_count }} {{ \Illuminate\Support\Str::plural('piece', $collection->products_count) }}
                            </p>
                            <h3 class="mt-3 font-display text-3xl font-semibold sm:text-4xl">{{ $collection->name }}</h3>
                            @if ($collection->description)
                                <p @class(['mt-3 line-clamp-2 text-sm leading-6', 'text-white/70' => $loop->odd, 'text-ink-soft' => $loop->even])>{{ $collection->description }}</p>
                            @endif
                        </div>
                        <div class="mt-8 flex items-end justify-between gap-4">
                            <div class="flex -space-x-6">
                                @foreach ($collection->products as $item)
                                    <img src="{{ store_image($item->mainImage()) }}" alt="" loading="lazy"
                                         @class(['aspect-[4/5] w-20 rounded-xl object-cover shadow-lift ring-4 transition duration-500 sm:w-28', 'ring-ink' => $loop->parent->odd, 'ring-sand' => $loop->parent->even, 'group-hover:-translate-y-2' => true])
                                         style="transition-delay: {{ $loop->index * 60 }}ms">
                                @endforeach
                            </div>
                            <span @class(['btn shrink-0 py-2.5', 'bg-white text-ink group-hover:bg-brand group-hover:text-white' => $loop->odd, 'bg-ink text-white group-hover:bg-brand' => $loop->even])>
                                Explore <x-heroicon-o-arrow-right class="size-4" />
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Featured --}}
    @if ($featured->isNotEmpty())
        <section class="container-x mt-20 sm:mt-24">
            <x-store.section-heading :eyebrow="$featuredTitle === 'Most loved' ? 'Customer favourites' : 'Keep browsing'" :title="$featuredTitle" :link="route('shop')" />
            <div class="grid grid-cols-2 gap-x-4 gap-y-9 sm:gap-x-5 lg:grid-cols-4">
                @foreach ($featured as $product)
                    <x-store.product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- WhatsApp band --}}
    @if ($wa = whatsapp_link('Hi! I would like to place an order.'))
        <section class="container-x mt-20 sm:mt-24">
            <div class="relative overflow-hidden rounded-[1.6rem] border border-line bg-white px-7 py-10 sm:px-12 sm:py-12">
                <div class="pointer-events-none absolute -right-16 -bottom-24 size-72 rounded-full bg-whatsapp/10"></div>
                <div class="relative flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
                    <div class="flex items-start gap-5">
                        <span class="hidden size-14 shrink-0 items-center justify-center rounded-2xl bg-whatsapp text-white sm:flex">
                            <x-store.whatsapp-icon class="size-7" />
                        </span>
                        <div>
                            <h2 class="heading-display text-2xl sm:text-3xl">Prefer to order on WhatsApp?</h2>
                            <p class="mt-2 max-w-xl text-sm leading-6 text-ink-soft">Send us a picture or the name of the item, your size and address. We will confirm the order on chat.</p>
                        </div>
                    </div>
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp shrink-0 px-8 py-3.5">
                        <x-store.whatsapp-icon class="size-5" /> Chat with us
                    </a>
                </div>
            </div>
        </section>
    @endif
</x-layouts::app>

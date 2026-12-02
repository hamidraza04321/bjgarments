<div x-data="{ filtersOpen: false }">
    {{-- Page header --}}
    <section @class(['relative overflow-hidden border-b border-line', 'bg-ink text-white' => $collection?->banner, 'bg-sand/60' => ! $collection?->banner])>
        @if ($collection?->banner)
            <img src="{{ store_image($collection->banner) }}" alt="" class="absolute inset-0 size-full object-cover opacity-45">
            <div class="absolute inset-0 bg-gradient-to-r from-ink via-ink/70 to-transparent"></div>
        @endif
        <div class="container-x relative py-10 sm:py-14">
            <nav class="flex flex-wrap items-center gap-1.5 text-xs opacity-70" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:opacity-100">Home</a>
                <x-heroicon-o-chevron-right class="size-3" />
                @if ($category?->parent)
                    <a href="{{ route('category', $category->parent) }}" class="hover:opacity-100">{{ $category->parent->name }}</a>
                    <x-heroicon-o-chevron-right class="size-3" />
                @endif
                @if ($category || $collection)
                    <a href="{{ route('shop') }}" class="hover:opacity-100">Shop</a>
                @else
                    <span>Shop</span>
                @endif
            </nav>
            <p class="eyebrow mt-5 {{ $collection?->banner ? '!text-gold' : '' }}">{{ $collection ? 'Collection' : ($category ? ($category->parent?->name ?? 'Category') : 'Our store') }}</p>
            <h1 class="heading-display mt-2 text-4xl sm:text-5xl {{ $collection?->banner ? '!text-white' : '' }}">{{ $heading }}</h1>
            @if ($text = $category?->description ?: $collection?->description)
                <p class="mt-4 max-w-2xl text-[15px] leading-7 {{ $collection?->banner ? 'text-white/75' : 'text-ink-soft' }}">{{ $text }}</p>
            @endif

            @if ($subNav->isNotEmpty())
                @php $parent = $category->parent ?? $category; @endphp
                <div class="no-scrollbar -mx-4 mt-7 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:px-0">
                    <a href="{{ route('category', $parent) }}" @class(['chip shrink-0', 'chip-active' => $category->is($parent)])>All {{ $parent->name }}</a>
                    @foreach ($subNav as $child)
                        <a href="{{ route('category', $child) }}" @class(['chip shrink-0', 'chip-active' => $category->is($child)])>{{ $child->name }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <div class="container-x mt-8 grid gap-10 lg:grid-cols-[250px_1fr]">
        {{-- Filters (sidebar on desktop, drawer on mobile) --}}
        <div x-cloak x-show="filtersOpen" x-transition.opacity class="fixed inset-0 z-50 bg-ink/50 lg:hidden" x-on:click="filtersOpen = false"></div>
        <aside class="fixed inset-y-0 left-0 z-50 w-[86%] max-w-sm -translate-x-full overflow-y-auto bg-cream p-6 shadow-lift transition-transform duration-300 lg:static lg:z-auto lg:w-auto lg:max-w-none lg:translate-x-0 lg:overflow-visible lg:bg-transparent lg:p-0 lg:shadow-none"
               :class="filtersOpen && '!translate-x-0'" aria-label="Filters">
            <div class="flex items-center justify-between lg:hidden">
                <h2 class="heading-display text-2xl">Filters</h2>
                <button type="button" class="icon-btn -mr-2" x-on:click="filtersOpen = false" aria-label="Close filters"><x-heroicon-o-x-mark class="size-6" /></button>
            </div>

            <div class="space-y-8 max-lg:mt-6 lg:sticky lg:top-28">
                <label class="flex cursor-pointer items-center justify-between gap-3">
                    <span class="text-sm font-semibold">In stock only</span>
                    <span class="relative inline-flex">
                        <input type="checkbox" wire:model.live="inStock" class="peer sr-only">
                        <span class="h-6 w-11 rounded-full bg-line transition peer-checked:bg-ink"></span>
                        <span class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                    </span>
                </label>

                @if ($sizeOptions->isNotEmpty())
                    <fieldset>
                        <legend class="text-xs font-semibold tracking-[0.18em] text-ink-soft uppercase">Size</legend>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($sizeOptions as $size)
                                <label wire:key="size-{{ $size->id }}" class="cursor-pointer">
                                    <input type="checkbox" value="{{ $size->id }}" wire:model.live="sizes" class="peer sr-only">
                                    <span class="flex min-w-11 items-center justify-center rounded-xl border border-line bg-white px-3 py-2 text-xs font-medium transition peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand hover:border-ink">{{ $size->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                @if ($colorOptions->isNotEmpty())
                    <fieldset>
                        <legend class="text-xs font-semibold tracking-[0.18em] text-ink-soft uppercase">Colour</legend>
                        <div class="mt-3 grid grid-cols-2 gap-1">
                            @foreach ($colorOptions as $color)
                                <label wire:key="color-{{ $color->id }}" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1.5 py-1.5 text-sm transition hover:bg-sand">
                                    <input type="checkbox" value="{{ $color->id }}" wire:model.live="colors" class="peer sr-only">
                                    <span class="size-5 shrink-0 rounded-full border border-ink/15 ring-2 ring-transparent ring-offset-2 ring-offset-cream transition peer-checked:ring-ink" style="background: {{ $color->hex ?: '#ddd' }}"></span>
                                    <span class="truncate peer-checked:font-semibold">{{ $color->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <fieldset>
                    <legend class="text-xs font-semibold tracking-[0.18em] text-ink-soft uppercase">Price ({{ config('store.currency') }})</legend>
                    <div class="mt-3 flex items-center gap-2">
                        <input type="number" inputmode="numeric" min="0" wire:model.live.debounce.700ms="min" placeholder="{{ $priceRange?->low !== null ? (int) $priceRange->low : 'Min' }}" class="field px-3 py-2.5" aria-label="Minimum price">
                        <span class="text-ink-soft">–</span>
                        <input type="number" inputmode="numeric" min="0" wire:model.live.debounce.700ms="max" placeholder="{{ $priceRange?->high !== null ? (int) ceil($priceRange->high) : 'Max' }}" class="field px-3 py-2.5" aria-label="Maximum price">
                    </div>
                </fieldset>

                @if ($this->activeFilterCount() > 0)
                    <button type="button" wire:click="clearFilters" class="text-sm font-semibold text-brand underline-offset-4 hover:underline">Clear all filters</button>
                @endif
            </div>

            <button type="button" x-on:click="filtersOpen = false" class="btn btn-primary mt-8 w-full lg:hidden">Show {{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</button>
        </aside>

        {{-- Results --}}
        <div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <button type="button" x-on:click="filtersOpen = true" class="btn btn-outline px-4 py-2.5 lg:hidden">
                        <x-heroicon-o-adjustments-horizontal class="size-4" /> Filters
                        @if ($this->activeFilterCount() > 0)
                            <span class="flex size-5 items-center justify-center rounded-full bg-brand text-[10px] text-white">{{ $this->activeFilterCount() }}</span>
                        @endif
                    </button>
                    <p class="text-sm text-ink-soft"><span class="font-semibold text-ink">{{ $products->total() }}</span> {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</p>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <span class="text-ink-soft max-sm:sr-only">Sort by</span>
                    <select wire:model.live="sort" class="field w-auto cursor-pointer py-2.5 pr-9 pl-4 font-medium">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            {{-- Active filter chips --}}
            @if ($this->activeFilterCount() > 0)
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($sizeOptions->whereIn('id', array_map('intval', $sizes)) as $size)
                        <button type="button" wire:click="removeSize({{ $size->id }})" class="chip">Size {{ $size->name }} <x-heroicon-o-x-mark class="size-3.5" /></button>
                    @endforeach
                    @foreach ($colorOptions->whereIn('id', array_map('intval', $colors)) as $color)
                        <button type="button" wire:click="removeColor({{ $color->id }})" class="chip"><span class="size-3 rounded-full border border-ink/10" style="background: {{ $color->hex }}"></span>{{ $color->name }} <x-heroicon-o-x-mark class="size-3.5" /></button>
                    @endforeach
                    @if ($min !== '' || $max !== '')
                        <button type="button" wire:click="$set('min', ''); $set('max', '')" class="chip">{{ $min !== '' ? money($min) : 'Any' }} – {{ $max !== '' ? money($max) : 'Any' }} <x-heroicon-o-x-mark class="size-3.5" /></button>
                    @endif
                    @if ($inStock)
                        <button type="button" wire:click="$set('inStock', false)" class="chip">In stock <x-heroicon-o-x-mark class="size-3.5" /></button>
                    @endif
                </div>
            @endif

            <div class="relative mt-7">
                <div wire:loading.delay class="absolute inset-0 z-10 rounded-2xl bg-cream/60 backdrop-blur-[1px]"></div>

                @if ($products->isEmpty())
                    <div class="card flex flex-col items-center px-6 py-20 text-center">
                        <span class="flex size-16 items-center justify-center rounded-full bg-sand"><x-heroicon-o-magnifying-glass class="size-7 text-ink-soft" /></span>
                        <h2 class="heading-display mt-5 text-2xl">Nothing found</h2>
                        <p class="mt-2 max-w-sm text-sm text-ink-soft">Try removing a filter or searching for something else.</p>
                        <div class="mt-7 flex flex-wrap justify-center gap-3">
                            @if ($this->activeFilterCount() > 0)
                                <button type="button" wire:click="clearFilters" class="btn btn-primary">Clear filters</button>
                            @endif
                            <a href="{{ route('shop') }}" class="btn btn-outline">See all products</a>
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-x-4 gap-y-9 sm:gap-x-5 md:grid-cols-3">
                        @foreach ($products as $product)
                            <x-store.product-card :product="$product" :eager="$loop->index < 3" wire:key="p-{{ $product->id }}" />
                        @endforeach
                    </div>

                    <div class="mt-14">
                        {{ $products->links('livewire.store.pagination') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@props(['product', 'eager' => false])
@php
    $images = $product->images ?? [];
    $discount = $product->discountPercent();
    $soldOut = $product->stockStatus() === \App\Models\Product::STOCK_OUT;
@endphp
<article {{ $attributes->class('group relative') }}>
    <a href="{{ route('product', $product) }}" class="block focus-visible:outline-none" aria-label="{{ $product->name }}">
        <div class="relative aspect-[4/5] overflow-hidden rounded-[var(--radius-card)] bg-sand ring-1 ring-line/60 transition duration-300 group-hover:shadow-lift group-focus-visible:ring-2 group-focus-visible:ring-brand">
            <img src="{{ store_image($images[0] ?? null) }}" alt="{{ $product->name }}" @if (! $eager) loading="lazy" @endif
                 class="absolute inset-0 size-full object-cover transition duration-700 ease-out group-hover:scale-[1.04] @if (isset($images[1])) group-hover:opacity-0 @endif">
            @isset($images[1])
                <img src="{{ store_image($images[1]) }}" alt="" loading="lazy" aria-hidden="true"
                     class="absolute inset-0 size-full object-cover opacity-0 transition duration-700 ease-out group-hover:scale-[1.04] group-hover:opacity-100">
            @endisset

            <div class="absolute top-3 left-3 flex flex-col items-start gap-1.5">
                @if ($soldOut)
                    <span class="badge bg-ink/85 text-white backdrop-blur">Sold out</span>
                @elseif ($discount)
                    <span class="badge bg-brand text-white">-{{ $discount }}%</span>
                @endif
                @if ($product->is_new_arrival && ! $soldOut)
                    <span class="badge bg-white/90 text-ink backdrop-blur">New</span>
                @endif
            </div>

            <div class="absolute inset-x-3 bottom-3 translate-y-3 opacity-0 transition duration-300 group-hover:translate-y-0 group-hover:opacity-100 max-lg:hidden">
                <span class="flex w-full items-center justify-center gap-2 rounded-full bg-white/95 py-2.5 text-xs font-semibold text-ink shadow-soft backdrop-blur">
                    {{ $soldOut ? 'View details' : ($product->has_variants ? 'Choose options' : 'View product') }}
                    <x-heroicon-o-arrow-right class="size-3.5" />
                </span>
            </div>
        </div>

        <div class="px-1 pt-3.5">
            @if ($product->category)
                <p class="text-[11px] font-medium tracking-wider text-ink-soft/70 uppercase">{{ $product->category->name }}</p>
            @endif
            <h3 class="mt-1 line-clamp-1 text-[15px] font-medium text-ink transition group-hover:text-brand">{{ $product->name }}</h3>
            <p class="mt-1.5 flex items-baseline gap-2">
                <span @class(['text-[15px] font-semibold', 'text-brand' => $discount, 'text-ink' => ! $discount])>{{ money($product->price) }}</span>
                @if ($discount)
                    <span class="text-xs text-ink-soft/70 line-through">{{ money($product->compare_at_price) }}</span>
                @endif
            </p>
            @if ($product->rating_count > 0)
                <p class="mt-1.5 flex items-center gap-1.5 text-xs text-ink-soft">
                    <x-store.stars :rating="$product->rating_avg" size="size-3.5" />
                    <span>({{ $product->rating_count }})</span>
                </p>
            @endif
        </div>
    </a>
</article>

@props(['light' => false])
@php
    $logo = $light ? (config('store.logo_light') ?: null) : config('store.logo');
@endphp
@if ($logo)
    <img src="{{ store_image($logo) }}" alt="{{ \App\Support\Brand::name() }}" {{ $attributes->class('h-10 w-auto max-w-[11rem] object-contain lg:h-11') }}>
@else
    <span {{ $attributes->class('flex items-center gap-2.5') }}>
        <span @class([
            'flex size-10 items-center justify-center rounded-xl font-display text-[17px] font-bold tracking-tight',
            'bg-ink text-white' => ! $light,
            'bg-white text-ink' => $light,
        ])>{{ \App\Support\Brand::initials() }}</span>
        <span class="leading-none">
            <span @class(['block font-display text-[19px] font-semibold tracking-tight', 'text-ink' => ! $light, 'text-white' => $light])>{{ \App\Support\Brand::name() }}</span>
            @if ($subtitle = config('store.logo_subtitle'))
                <span @class(['mt-1 block text-[9.5px] font-semibold tracking-[0.28em] uppercase', 'text-brand' => ! $light, 'text-gold' => $light])>{{ $subtitle }}</span>
            @endif
        </span>
    </span>
@endif

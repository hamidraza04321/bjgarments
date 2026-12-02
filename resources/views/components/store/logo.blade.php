@props(['light' => false])
<span {{ $attributes->class('flex items-center gap-2.5') }}>
    <span @class([
        'flex size-10 items-center justify-center rounded-xl font-display text-[17px] font-bold tracking-tight',
        'bg-ink text-white' => ! $light,
        'bg-white text-ink' => $light,
    ])>{{ \App\Support\Brand::initials() }}</span>
    <span class="leading-none">
        <span @class(['block font-display text-[19px] font-semibold tracking-tight', 'text-ink' => ! $light, 'text-white' => $light])>{{ \App\Support\Brand::name() }}</span>
        <span @class(['mt-1 block text-[9.5px] font-semibold tracking-[0.28em] uppercase', 'text-brand' => ! $light, 'text-gold' => $light])>Clothing</span>
    </span>
</span>

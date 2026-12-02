<div>
    <button type="button" class="icon-btn -mr-2" x-on:click="$dispatch('open-cart')" aria-label="Open cart, {{ $count }} {{ \Illuminate\Support\Str::plural('item', $count) }}">
        <x-heroicon-o-shopping-bag class="size-5.5" />
        @if ($count > 0)
            <span wire:key="count-{{ $count }}" class="absolute top-0.5 right-0.5 flex min-w-[18px] animate-fade-up items-center justify-center rounded-full bg-brand px-1 text-[10px] leading-[18px] font-bold text-white ring-2 ring-cream">{{ $count > 99 ? '99+' : $count }}</span>
        @endif
    </button>
</div>

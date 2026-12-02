@props(['eyebrow' => null, 'title', 'link' => null, 'linkLabel' => 'View all'])
<div {{ $attributes->class('mb-8 flex items-end justify-between gap-6 sm:mb-10') }}>
    <div>
        @if ($eyebrow)
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif
        <h2 class="heading-display mt-2 text-3xl sm:text-4xl">{{ $title }}</h2>
    </div>
    @if ($link)
        <a href="{{ $link }}" class="group hidden shrink-0 items-center gap-2 text-sm font-semibold text-ink sm:inline-flex">
            {{ $linkLabel }}
            <span class="flex size-8 items-center justify-center rounded-full border border-ink/15 transition group-hover:border-ink group-hover:bg-ink group-hover:text-white">
                <x-heroicon-o-arrow-right class="size-3.5" />
            </span>
        </a>
    @endif
</div>

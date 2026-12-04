<x-layouts::app :title="$page->title" :description="$page->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($page->html()), 160)">
    <div class="border-b border-line bg-sand/50">
        <div class="container-x py-12 sm:py-16">
            <nav class="flex items-center gap-2 text-xs text-ink-soft" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-ink">Home</a>
                <x-heroicon-o-chevron-right class="size-3" />
                <span class="text-ink">{{ $page->title }}</span>
            </nav>
            <h1 class="heading-display mt-4 text-4xl sm:text-5xl">{{ $page->title }}</h1>
            <p class="mt-3 text-sm text-ink-soft">Updated {{ $page->updated_at->format('d M Y') }}</p>
        </div>
    </div>

    <div class="container-x grid gap-12 py-12 sm:py-16 lg:grid-cols-[1fr_20rem] lg:gap-20">
        <article class="prose-store prose-page max-w-3xl text-base leading-8">
            {!! $page->html() !!}
        </article>

        <aside class="lg:sticky lg:top-28 lg:self-start">
            <div class="card p-6">
                <p class="text-sm font-semibold">Still have a question?</p>
                <p class="mt-1.5 text-sm leading-6 text-ink-soft">We reply quickly on WhatsApp, {{ config('store.contact.hours') }}.</p>
                @if ($wa = whatsapp_link('Hi! I have a question about '.$page->title.'.'))
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp mt-5 w-full">
                        <x-store.whatsapp-icon class="size-4" /> Chat on WhatsApp
                    </a>
                @endif
                @if ($phone = config('store.contact.phone'))
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="btn btn-outline mt-2 w-full">
                        <x-heroicon-o-phone class="size-4" /> {{ $phone }}
                    </a>
                @endif
            </div>

            @php $others = \App\Models\Page::footer()->where('id', '!=', $page->id); @endphp
            @if ($others->isNotEmpty())
                <nav class="mt-6 px-2" aria-label="More information">
                    <p class="text-xs font-semibold tracking-[0.2em] text-ink-soft uppercase">More information</p>
                    <ul class="mt-3 space-y-2.5 text-sm">
                        @foreach ($others as $other)
                            <li><a href="{{ route('page', $other) }}" class="text-ink-soft transition hover:text-brand">{{ $other->title }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </aside>
    </div>
</x-layouts::app>

@props(['banners'])
{{-- Home page slides from Admin → Website → Home banners --}}
<section class="container-x pt-4 sm:pt-6"
         x-data="bannerSlider({{ $banners->count() }})"
         @mouseenter="stop()" @mouseleave="play()"
         @touchstart.passive="swipeStart($event)" @touchend="swipeEnd($event)"
         aria-roledescription="carousel" aria-label="Featured">
    <div class="relative h-[min(68vh,560px)] min-h-[440px] overflow-hidden rounded-[1.75rem] bg-ink shadow-lift sm:aspect-[16/9] sm:h-auto sm:min-h-0 lg:aspect-[12/5]">
        @foreach ($banners as $banner)
            @php
                $center = $banner->text_position === 'center';
                $dark = $banner->dark_text;
                $url = $banner->url();
            @endphp
            <div class="absolute inset-0 transition-opacity duration-700 ease-out"
                 x-bind:class="i === {{ $loop->index }} ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none'"
                 @if (! $loop->first) x-cloak @endif
                 role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $loop->count }}">
                <picture>
                    @if ($banner->mobile_image)
                        <source media="(min-width: 640px)" srcset="{{ store_image($banner->image) }}">
                    @endif
                    <img src="{{ store_image($banner->mobile_image ?: $banner->image) }}" alt="{{ $banner->title }}"
                         class="size-full object-cover" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                </picture>

                {{-- Shade so the words stay readable on any picture --}}
                <div @class([
                    'absolute inset-0',
                    'bg-gradient-to-t from-ink/80 via-ink/25 to-transparent sm:bg-gradient-to-r sm:from-ink/70 sm:via-ink/30' => ! $dark && ! $center,
                    'bg-gradient-to-t from-ink/75 via-ink/30 to-ink/10' => ! $dark && $center,
                    'bg-gradient-to-t from-cream/90 via-cream/30 to-transparent sm:bg-gradient-to-r sm:from-cream/85 sm:via-cream/30' => $dark && ! $center,
                    'bg-gradient-to-t from-cream/85 via-cream/35 to-cream/10' => $dark && $center,
                ])></div>

                @if ($url)
                    {{-- The whole picture is clickable --}}
                    <a href="{{ $url }}" class="absolute inset-0" aria-hidden="true" tabindex="-1"></a>
                @endif

                <div @class([
                    'pointer-events-none absolute inset-0 flex flex-col justify-end p-6 pb-14 sm:justify-center sm:p-12 lg:p-16',
                    'items-center text-center' => $center,
                    'items-start' => ! $center,
                    'text-white' => ! $dark,
                    'text-ink' => $dark,
                ])>
                    <div class="max-w-xl" x-show="i === {{ $loop->index }}"
                         x-transition:enter="transition duration-700 delay-150 ease-out" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0">
                        @if ($banner->eyebrow)
                            <p @class(['flex items-center gap-3 text-[11px] font-semibold tracking-[0.25em] uppercase', 'justify-center' => $center, 'text-gold' => ! $dark, 'text-brand' => $dark])>
                                <span class="h-px w-7 bg-current"></span>{{ $banner->eyebrow }}
                            </p>
                        @endif
                        @if ($loop->first)
                            <h1 @class(["heading-display mt-3 text-[2.2rem] leading-[1.05] sm:text-5xl lg:text-6xl", "!text-white" => ! $dark])>{{ $banner->title }}</h1>
                        @else
                            <h2 @class(["heading-display mt-3 text-[2.2rem] leading-[1.05] sm:text-5xl lg:text-6xl", "!text-white" => ! $dark])>{{ $banner->title }}</h2>
                        @endif
                        @if ($banner->subtitle)
                            <p @class(['mt-4 text-sm leading-6 sm:text-lg sm:leading-7', 'text-white/85' => ! $dark, 'text-ink-soft' => $dark])>{{ $banner->subtitle }}</p>
                        @endif
                        @if ($url)
                            <a href="{{ $url }}" @class(['pointer-events-auto btn mt-7 px-8 py-3.5', 'btn-brand' => ! $dark, 'btn-primary' => $dark])>
                                {{ $banner->button_text ?: 'Shop now' }}
                                <x-heroicon-o-arrow-right class="size-4" />
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

        @if ($banners->count() > 1)
            <div class="absolute inset-x-0 bottom-5 z-20 flex justify-center gap-2">
                @foreach ($banners as $banner)
                    <button type="button" @click="go({{ $loop->index }})"
                            class="h-1.5 rounded-full transition-all duration-500"
                            x-bind:class="i === {{ $loop->index }} ? 'w-8 bg-white' : 'w-1.5 bg-white/50 hover:bg-white/80'"
                            aria-label="Show slide {{ $loop->iteration }}"></button>
                @endforeach
            </div>
            <button type="button" @click="go(i - 1)" class="absolute top-1/2 left-4 z-20 hidden size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/85 text-ink shadow-soft backdrop-blur transition hover:bg-white sm:flex" aria-label="Previous slide">
                <x-heroicon-o-chevron-left class="size-5" />
            </button>
            <button type="button" @click="go(i + 1)" class="absolute top-1/2 right-4 z-20 hidden size-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/85 text-ink shadow-soft backdrop-blur transition hover:bg-white sm:flex" aria-label="Next slide">
                <x-heroicon-o-chevron-right class="size-5" />
            </button>
        @endif
    </div>
</section>

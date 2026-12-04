@props([
    'title' => null,
    'description' => null,
    'image' => null,
])
@php
    $storeName = \App\Support\Brand::name();
    $pageTitle = $title ? $title.' | '.$storeName : $storeName.' – '.config('store.tagline');
    $pageDescription = \Illuminate\Support\Str::limit(strip_tags($description ?: config('store.tagline')), 160);
    $menu = \App\Support\Storefront::menu();
    $freeOver = (int) config('store.shipping.free_over');
    $brandColor = config('store.brand_color');
    $announcement = config('store.announcement');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="theme-color" content="#17131c">

    <meta property="og:site_name" content="{{ $storeName }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($image)
        <meta property="og:image" content="{{ $image }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif

    <link rel="icon" href="{{ store_favicon() }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Main colour from Settings, laid over the theme default --}}
    @if ($brandColor && preg_match('/^#[0-9a-fA-F]{6}$/', $brandColor) && strtolower($brandColor) !== '#be123c')
        <style>:root{--color-brand:{{ $brandColor }};--color-brand-dark:color-mix(in oklab,{{ $brandColor }} 82%,black);--color-brand-soft:color-mix(in oklab,{{ $brandColor }} 7%,white)}</style>
    @endif
    {{ $head ?? '' }}
</head>
<body class="min-h-screen" x-data="{ menuOpen: false, searchOpen: false }" @keydown.escape.window="menuOpen = false; searchOpen = false">

    {{-- Announcement bar --}}
    <div class="bg-ink text-[12px] text-white/85">
        <div class="container-x flex h-9 items-center justify-center gap-6 sm:justify-between">
            <p class="flex items-center gap-2">
                @if ($announcement)
                    <x-heroicon-o-sparkles class="size-4 text-gold" />
                    {{ $announcement }}
                @elseif ($freeOver > 0)
                    <x-heroicon-o-truck class="size-4 text-gold" />
                    Free delivery on orders over <span class="font-semibold text-white">{{ money($freeOver) }}</span>
                @else
                    <x-heroicon-o-truck class="size-4 text-gold" />
                    Delivery all over Pakistan
                @endif
            </p>
            <p class="hidden items-center gap-5 sm:flex">
                <span class="flex items-center gap-1.5"><x-heroicon-o-banknotes class="size-4 text-gold" /> Cash on Delivery</span>
                <a href="{{ route('track-order') }}" class="hover:text-white">Track your order</a>
            </p>
        </div>
    </div>

    {{-- Header --}}
    <header class="sticky top-0 z-40 border-b border-line/80 bg-cream/90 backdrop-blur-md">
        <div class="container-x flex h-16 items-center gap-3 lg:h-20">
            <button type="button" class="icon-btn -ml-2 lg:hidden" @click="menuOpen = true" aria-label="Open menu">
                <x-heroicon-o-bars-3 class="size-6" />
            </button>

            <a href="{{ route('home') }}" class="shrink-0" aria-label="{{ $storeName }} home">
                <x-store.logo />
            </a>

            <nav class="ml-8 hidden h-full items-center gap-1 lg:flex" aria-label="Main">
                <a href="{{ route('shop') }}"
                   @class(['flex h-full items-center px-3 text-sm font-medium transition hover:text-brand', 'text-brand' => request()->routeIs('shop')])>
                    Shop all
                </a>
                @foreach ($menu as $category)
                    <div class="group relative flex h-full items-center">
                        <a href="{{ route('category', $category) }}"
                           @class(['flex h-full items-center gap-1 px-3 text-sm font-medium transition hover:text-brand', 'text-brand' => request()->route('category')?->is($category) || request()->route('category')?->parent_id === $category->id])>
                            {{ $category->name }}
                            @if ($category->children->isNotEmpty())
                                <x-heroicon-o-chevron-down class="size-3.5 opacity-60 transition group-hover:rotate-180" />
                            @endif
                        </a>
                        @if ($category->children->isNotEmpty())
                            <div class="invisible absolute top-full left-0 z-50 min-w-56 translate-y-2 pt-1 opacity-0 transition duration-200 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                                <div class="card p-2">
                                    @foreach ($category->children as $child)
                                        <a href="{{ route('category', $child) }}" class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm text-ink-soft transition hover:bg-sand hover:text-ink">
                                            {{ $child->name }}
                                            <x-heroicon-o-arrow-right class="size-3.5 opacity-0 transition group-hover:opacity-40" />
                                        </a>
                                    @endforeach
                                    <a href="{{ route('category', $category) }}" class="mt-1 block rounded-lg border-t border-line px-3 pt-3 pb-2 text-xs font-semibold tracking-wide text-brand uppercase">
                                        View all {{ $category->name }}
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-1">
                <button type="button" class="icon-btn" @click="searchOpen = !searchOpen; $nextTick(() => $refs.search?.focus())" aria-label="Search">
                    <x-heroicon-o-magnifying-glass class="size-5.5" />
                </button>
                <a href="{{ route('track-order') }}" class="icon-btn hidden sm:inline-flex" aria-label="Track order" title="Track order">
                    <x-heroicon-o-truck class="size-5.5" />
                </a>
                <livewire:store.cart-button />
            </div>
        </div>

        {{-- Search panel --}}
        <div x-cloak x-show="searchOpen" x-transition.opacity.duration.200ms @click.outside="searchOpen = false"
             class="absolute inset-x-0 top-full border-b border-line bg-cream shadow-soft">
            <form action="{{ route('shop') }}" method="get" class="container-x flex items-center gap-3 py-4" role="search">
                <x-heroicon-o-magnifying-glass class="size-5 shrink-0 text-ink-soft" />
                <input x-ref="search" type="search" name="q" value="{{ request('q') }}" placeholder="Search kurta, lawn suit, dupatta…"
                       class="w-full bg-transparent py-2 text-base outline-none placeholder:text-ink-soft/60" autocomplete="off">
                <button type="submit" class="btn btn-primary py-2.5">Search</button>
            </form>
        </div>
    </header>

    {{-- Mobile menu --}}
    <div x-cloak x-show="menuOpen" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
        <div x-show="menuOpen" x-transition.opacity class="absolute inset-0 bg-ink/50" @click="menuOpen = false"></div>
        <aside x-show="menuOpen"
               x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
               x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
               class="absolute inset-y-0 left-0 flex w-[86%] max-w-sm flex-col bg-cream shadow-lift">
            <div class="flex h-16 items-center justify-between border-b border-line px-5">
                <x-store.logo />
                <button type="button" class="icon-btn -mr-2" @click="menuOpen = false" aria-label="Close menu">
                    <x-heroicon-o-x-mark class="size-6" />
                </button>
            </div>
            <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Mobile">
                <a href="{{ route('shop') }}" class="flex items-center justify-between rounded-xl px-3 py-3.5 text-[15px] font-medium hover:bg-sand">
                    Shop all <x-heroicon-o-arrow-right class="size-4 opacity-40" />
                </a>
                @foreach ($menu as $category)
                    <div x-data="{ open: false }" class="border-t border-line/60">
                        @if ($category->children->isNotEmpty())
                            <button type="button" @click="open = !open" class="flex w-full items-center justify-between rounded-xl px-3 py-3.5 text-[15px] font-medium hover:bg-sand">
                                {{ $category->name }}
                                <x-heroicon-o-chevron-down class="size-4 opacity-50 transition" ::class="open && 'rotate-180'" />
                            </button>
                            <div x-show="open" x-collapse class="pb-2 pl-3">
                                <a href="{{ route('category', $category) }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-brand">All {{ $category->name }}</a>
                                @foreach ($category->children as $child)
                                    <a href="{{ route('category', $child) }}" class="block rounded-lg px-3 py-2.5 text-sm text-ink-soft hover:bg-sand hover:text-ink">{{ $child->name }}</a>
                                @endforeach
                            </div>
                        @else
                            <a href="{{ route('category', $category) }}" class="flex items-center justify-between rounded-xl px-3 py-3.5 text-[15px] font-medium hover:bg-sand">
                                {{ $category->name }} <x-heroicon-o-arrow-right class="size-4 opacity-40" />
                            </a>
                        @endif
                    </div>
                @endforeach
            </nav>
            <div class="space-y-2 border-t border-line p-5">
                <a href="{{ route('track-order') }}" class="btn btn-outline w-full"><x-heroicon-o-truck class="size-4" /> Track your order</a>
                @if ($wa = whatsapp_link('Hi! I need help with an order.'))
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-whatsapp w-full"><x-store.whatsapp-icon class="size-4" /> Chat on WhatsApp</a>
                @endif
            </div>
        </aside>
    </div>

    <main id="main">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="mt-24 bg-ink text-white/70">
        <div class="container-x grid gap-12 py-16 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.2fr]">
            <div>
                <x-store.logo light />
                <p class="mt-5 max-w-xs text-sm leading-6">{{ config('store.tagline') }}. Order online and pay in cash when your parcel arrives.</p>
                @php
                    $socials = array_filter([
                        'Facebook' => config('store.social.facebook'),
                        'Instagram' => config('store.social.instagram'),
                        'TikTok' => config('store.social.tiktok'),
                    ]);
                @endphp
                @if ($socials)
                    <div class="mt-6 flex flex-wrap gap-2">
                        @foreach ($socials as $label => $link)
                            <a href="{{ $link }}" target="_blank" rel="noopener" class="rounded-full border border-white/15 px-4 py-2 text-xs font-medium text-white transition hover:border-white/40">{{ $label }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <h3 class="text-xs font-semibold tracking-[0.2em] text-white uppercase">Shop</h3>
                <ul class="mt-5 space-y-3 text-sm">
                    <li><a href="{{ route('shop') }}" class="transition hover:text-white">All products</a></li>
                    @foreach ($menu as $category)
                        <li><a href="{{ route('category', $category) }}" class="transition hover:text-white">{{ $category->name }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3 class="text-xs font-semibold tracking-[0.2em] text-white uppercase">Help</h3>
                <ul class="mt-5 space-y-3 text-sm">
                    <li><a href="{{ route('track-order') }}" class="transition hover:text-white">Track your order</a></li>
                    <li><a href="{{ route('cart') }}" class="transition hover:text-white">Your cart</a></li>
                    @if ($wa = whatsapp_link())
                        <li><a href="{{ $wa }}" target="_blank" rel="noopener" class="transition hover:text-white">Chat on WhatsApp</a></li>
                    @endif
                    @foreach (\App\Models\Page::footer() as $footerPage)
                        <li><a href="{{ route('page', $footerPage) }}" class="transition hover:text-white">{{ $footerPage->title }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3 class="text-xs font-semibold tracking-[0.2em] text-white uppercase">Contact</h3>
                <ul class="mt-5 space-y-3.5 text-sm">
                    @if ($phone = config('store.contact.phone'))
                        <li class="flex gap-3"><x-heroicon-o-phone class="mt-0.5 size-4 shrink-0 text-gold" /><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="hover:text-white">{{ $phone }}</a></li>
                    @endif
                    @if ($email = config('store.contact.email'))
                        <li class="flex gap-3"><x-heroicon-o-envelope class="mt-0.5 size-4 shrink-0 text-gold" /><a href="mailto:{{ $email }}" class="break-all hover:text-white">{{ $email }}</a></li>
                    @endif
                    @if ($address = config('store.contact.address'))
                        <li class="flex gap-3"><x-heroicon-o-map-pin class="mt-0.5 size-4 shrink-0 text-gold" />{{ $address }}</li>
                    @endif
                    @if ($hours = config('store.contact.hours'))
                        <li class="flex gap-3"><x-heroicon-o-clock class="mt-0.5 size-4 shrink-0 text-gold" />{{ $hours }}</li>
                    @endif
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="container-x flex flex-col items-center justify-between gap-3 py-6 text-xs sm:flex-row">
                <p>© {{ now()->year }} {{ $storeName }}. All rights reserved.</p>
                <p class="flex items-center gap-2"><x-heroicon-o-shield-check class="size-4 text-gold" /> Cash on Delivery all over Pakistan</p>
            </div>
        </div>
    </footer>

    {{-- Floating WhatsApp --}}
    {{-- Hidden where it would cover the buy / place-order buttons --}}
    @if (! request()->routeIs('product', 'checkout') && ($wa = whatsapp_link('Hi! I have a question about '.$storeName.'.')))
        <a href="{{ $wa }}" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"
           class="fixed right-4 bottom-4 z-30 flex size-14 items-center justify-center rounded-full bg-whatsapp text-white shadow-lift transition hover:scale-105 sm:right-6 sm:bottom-6">
            <x-store.whatsapp-icon class="size-7" />
            <span class="absolute inset-0 -z-10 animate-ping rounded-full bg-whatsapp/40 [animation-duration:2.5s]"></span>
        </a>
    @endif

    <livewire:store.cart-drawer />

    {{-- Toasts: dispatch a "toast" event with { message, type } --}}
    <div x-data="{ toasts: [], add(e) { const t = { id: Date.now() + Math.random(), ...e.detail }; this.toasts.push(t); setTimeout(() => this.toasts = this.toasts.filter(x => x.id !== t.id), 3500) } }"
         @toast.window="add($event)"
         class="pointer-events-none fixed inset-x-0 top-20 z-[60] flex flex-col items-center gap-2 px-4" aria-live="polite">
        <template x-for="t in toasts" :key="t.id">
            <div x-transition.opacity.duration.300ms
                 class="pointer-events-auto flex items-center gap-3 rounded-full bg-ink py-3 pr-5 pl-3 text-sm text-white shadow-lift">
                <span class="flex size-6 items-center justify-center rounded-full" :class="t.type === 'error' ? 'bg-brand' : 'bg-emerald-500'">
                    <svg x-show="t.type !== 'error'" class="size-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 011.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg>
                    <span x-show="t.type === 'error'" class="text-xs font-bold">!</span>
                </span>
                <span x-text="t.message"></span>
            </div>
        </template>
    </div>
</body>
</html>

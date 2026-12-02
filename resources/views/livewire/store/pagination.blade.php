@php
    $scrollTo = 'window.scrollTo({ top: 0, behavior: \'smooth\' })';
@endphp
@if ($paginator->hasPages())
    <nav class="flex flex-col items-center gap-4" aria-label="Pages">
        <div class="flex items-center gap-1.5">
            <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollTo }}"
                    class="flex size-11 items-center justify-center rounded-full border border-line bg-white transition hover:border-ink disabled:pointer-events-none disabled:opacity-40"
                    @disabled($paginator->onFirstPage()) aria-label="Previous page">
                <x-heroicon-o-chevron-left class="size-4" />
            </button>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-sm text-ink-soft">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <button type="button" wire:key="page-{{ $page }}" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollTo }}"
                                @class([
                                    'flex size-11 items-center justify-center rounded-full text-sm font-semibold transition',
                                    'bg-ink text-white' => $page == $paginator->currentPage(),
                                    'hover:bg-sand max-sm:hidden' => $page != $paginator->currentPage(),
                                ])
                                @if ($page == $paginator->currentPage()) aria-current="page" @endif>
                            {{ $page }}
                        </button>
                    @endforeach
                @endif
            @endforeach

            <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollTo }}"
                    class="flex size-11 items-center justify-center rounded-full border border-line bg-white transition hover:border-ink disabled:pointer-events-none disabled:opacity-40"
                    @disabled(! $paginator->hasMorePages()) aria-label="Next page">
                <x-heroicon-o-chevron-right class="size-4" />
            </button>
        </div>
        <p class="text-xs text-ink-soft">Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</p>
    </nav>
@endif

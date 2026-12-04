<section id="reviews" class="container-x mt-24 scroll-mt-28">
    <div class="grid gap-10 lg:grid-cols-[22rem_1fr] lg:gap-16">

        {{-- Summary --}}
        <div class="lg:sticky lg:top-28 lg:self-start">
            <p class="eyebrow">Reviews</p>
            <h2 class="heading-display mt-3 text-3xl">What customers say</h2>

            @if ($product->rating_count > 0)
                <div class="mt-6 flex items-center gap-4">
                    <p class="font-display text-5xl font-semibold">{{ number_format($product->rating_avg, 1) }}</p>
                    <div>
                        <x-store.stars :rating="$product->rating_avg" size="size-5" />
                        <p class="mt-1 text-sm text-ink-soft">{{ $product->rating_count }} {{ str('review')->plural($product->rating_count) }}</p>
                    </div>
                </div>
                <ul class="mt-6 space-y-2">
                    @for ($star = 5; $star >= 1; $star--)
                        @php $count = (int) ($breakdown[$star] ?? 0); @endphp
                        <li class="flex items-center gap-3 text-xs text-ink-soft">
                            <span class="w-3 font-medium text-ink">{{ $star }}</span>
                            <x-heroicon-s-star class="size-3.5 text-gold" />
                            <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-sand">
                                <span class="block h-full rounded-full bg-gold" style="width: {{ $product->rating_count ? round($count / $product->rating_count * 100) : 0 }}%"></span>
                            </span>
                            <span class="w-6 text-right">{{ $count }}</span>
                        </li>
                    @endfor
                </ul>
            @else
                <p class="mt-4 text-sm leading-6 text-ink-soft">No reviews yet. Bought this? Your review helps other customers choose.</p>
            @endif

            @if ($canWrite && ! $writing && ! $sent)
                <button type="button" wire:click="$set('writing', true)" class="btn btn-outline mt-7 w-full sm:w-auto">
                    <x-heroicon-o-pencil-square class="size-4" /> Write a review
                </button>
            @endif
        </div>

        <div>
            {{-- Thank-you note --}}
            @if ($sent)
                <div class="mb-8 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-sm text-emerald-900">
                    <x-heroicon-o-check-circle class="size-5 shrink-0 text-emerald-600" />
                    <p>
                        <span class="font-semibold">Thank you for your review!</span>
                        {{ config('store.reviews.auto_approve') ? 'It is now on the page.' : 'It will show here after a quick check.' }}
                    </p>
                </div>
            @endif

            {{-- Form --}}
            @if ($canWrite && $writing)
                <form wire:submit="submit" class="card mb-10 p-6 sm:p-8">
                    <div class="flex items-start justify-between gap-4">
                        <h3 class="text-lg font-semibold">Your review</h3>
                        <button type="button" wire:click="$set('writing', false)" class="icon-btn -mt-1 -mr-2" aria-label="Close">
                            <x-heroicon-o-x-mark class="size-5" />
                        </button>
                    </div>

                    <div class="mt-5" x-data="{ hover: 0 }">
                        <p class="text-sm font-medium">Your rating</p>
                        <div class="mt-2 flex gap-1" @mouseleave="hover = 0" role="radiogroup" aria-label="Rating">
                            @for ($star = 1; $star <= 5; $star++)
                                <button type="button" wire:click="$set('rating', {{ $star }})" @mouseenter="hover = {{ $star }}"
                                        class="rounded-md p-0.5 transition hover:scale-110"
                                        role="radio" aria-checked="{{ $rating === $star ? 'true' : 'false' }}" aria-label="{{ $star }} {{ str('star')->plural($star) }}">
                                    <x-heroicon-s-star class="size-8 transition"
                                        x-bind:class="(hover || {{ $rating }}) >= {{ $star }} ? 'text-gold' : 'text-line'" />
                                </button>
                            @endfor
                        </div>
                        @error('rating') <p class="mt-1.5 text-xs font-medium text-brand">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="r-name" class="text-sm font-medium">Name</label>
                            <input id="r-name" type="text" wire:model.blur="name" class="field mt-1.5" autocomplete="name" maxlength="80">
                            @error('name') <p class="mt-1.5 text-xs font-medium text-brand">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="r-phone" class="text-sm font-medium">Mobile number</label>
                            <input id="r-phone" type="tel" wire:model.blur="phone" class="field mt-1.5" placeholder="0300 1234567" autocomplete="tel" maxlength="20">
                            @error('phone') <p class="mt-1.5 text-xs font-medium text-brand">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="r-city" class="text-sm font-medium">City <span class="font-normal text-ink-soft">(optional)</span></label>
                            <input id="r-city" type="text" wire:model.blur="city" class="field mt-1.5" autocomplete="address-level2" maxlength="60">
                        </div>
                    </div>
                    <p class="mt-2 flex items-center gap-1.5 text-xs text-ink-soft">
                        <x-heroicon-o-lock-closed class="size-3.5" /> Your number is never shown. It lets us mark reviews from real buyers.
                    </p>

                    <div class="mt-5">
                        <label for="r-body" class="text-sm font-medium">Your review</label>
                        <textarea id="r-body" wire:model.blur="body" rows="4" class="field mt-1.5" maxlength="1500"
                                  placeholder="How is the fabric, stitching and fit?"></textarea>
                        @error('body') <p class="mt-1.5 text-xs font-medium text-brand">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn btn-brand mt-6 w-full sm:w-auto" wire:loading.attr="disabled" wire:target="submit">
                        <span wire:loading.remove wire:target="submit">Send review</span>
                        <span wire:loading wire:target="submit">Sending…</span>
                    </button>
                </form>
            @endif

            {{-- List --}}
            @if ($reviews->isNotEmpty())
                <ul class="divide-y divide-line border-y border-line">
                    @foreach ($reviews as $review)
                        <li wire:key="review-{{ $review->id }}" class="py-7">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 items-center justify-center rounded-full bg-sand text-sm font-semibold text-ink">
                                        {{ mb_strtoupper(mb_substr($review->name, 0, 1)) }}
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold">
                                            {{ $review->displayName() }}
                                            @if ($review->city)
                                                <span class="font-normal text-ink-soft">· {{ $review->city }}</span>
                                            @endif
                                        </p>
                                        @if ($review->is_verified)
                                            <p class="mt-0.5 flex items-center gap-1 text-xs font-medium text-emerald-700">
                                                <x-heroicon-s-check-badge class="size-4" /> Verified buyer
                                            </p>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <x-store.stars :rating="$review->rating" />
                                    <span class="text-xs text-ink-soft">{{ $review->created_at->format('d M Y') }}</span>
                                </div>
                            </div>
                            @if ($review->body)
                                <p class="mt-4 text-[15px] leading-7 whitespace-pre-line text-ink">{{ $review->body }}</p>
                            @endif
                            @if ($review->reply)
                                <div class="mt-4 rounded-xl border-l-2 border-brand bg-sand/60 px-4 py-3 text-sm">
                                    <p class="text-xs font-semibold tracking-wide text-brand uppercase">Reply from {{ config('app.name') }}</p>
                                    <p class="mt-1 leading-6 whitespace-pre-line text-ink-soft">{{ $review->reply }}</p>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($product->rating_count > $reviews->count())
                    <button type="button" wire:click="showMore" class="btn btn-outline mt-8">
                        Show more reviews
                    </button>
                @endif
            @elseif (! $writing && ! $sent)
                <div class="flex flex-col items-center rounded-2xl border border-dashed border-line px-6 py-14 text-center">
                    <span class="flex size-12 items-center justify-center rounded-full bg-sand text-gold">
                        <x-heroicon-s-star class="size-6" />
                    </span>
                    <p class="mt-4 font-semibold">Be the first to review</p>
                    <p class="mt-1 max-w-sm text-sm text-ink-soft">Share how the fabric, stitching and fit felt.</p>
                </div>
            @endif
        </div>
    </div>
</section>

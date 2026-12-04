@props(['rating' => 0, 'size' => 'size-4'])
{{-- Five stars, filled to the rating (halves shown as partly filled) --}}
@php $rating = max(0, min(5, (float) $rating)); @endphp
<span {{ $attributes->class('inline-flex items-center gap-0.5') }} role="img" aria-label="{{ rtrim(rtrim(number_format($rating, 1), '0'), '.') }} out of 5 stars">
    @for ($i = 1; $i <= 5; $i++)
        @php $fill = max(0, min(1, $rating - ($i - 1))) * 100; @endphp
        <span class="relative inline-block {{ $size }}">
            <svg class="absolute inset-0 {{ $size }} text-line" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.05 2.93c.3-.92 1.6-.92 1.9 0l1.38 4.24a1 1 0 0 0 .95.69h4.46c.97 0 1.37 1.24.59 1.81l-3.6 2.62a1 1 0 0 0-.37 1.12l1.38 4.24c.3.92-.76 1.69-1.54 1.12l-3.6-2.62a1 1 0 0 0-1.18 0l-3.6 2.62c-.78.57-1.84-.2-1.54-1.12l1.38-4.24a1 1 0 0 0-.37-1.12L1.71 9.67c-.78-.57-.38-1.81.59-1.81h4.46a1 1 0 0 0 .95-.69l1.34-4.24Z"/></svg>
            @if ($fill > 0)
                <span class="absolute inset-0 overflow-hidden" style="width: {{ $fill }}%">
                    <svg class="{{ $size }} text-gold" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.05 2.93c.3-.92 1.6-.92 1.9 0l1.38 4.24a1 1 0 0 0 .95.69h4.46c.97 0 1.37 1.24.59 1.81l-3.6 2.62a1 1 0 0 0-.37 1.12l1.38 4.24c.3.92-.76 1.69-1.54 1.12l-3.6-2.62a1 1 0 0 0-1.18 0l-3.6 2.62c-.78.57-1.84-.2-1.54-1.12l1.38-4.24a1 1 0 0 0-.37-1.12L1.71 9.67c-.78-.57-.38-1.81.59-1.81h4.46a1 1 0 0 0 .95-.69l1.34-4.24Z"/></svg>
                </span>
            @endif
        </span>
    @endfor
</span>

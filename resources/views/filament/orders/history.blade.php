@php
    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $events = $order->events()->with('user:id,name')->get();
@endphp
<ol class="bj-timeline">
    @forelse ($events as $event)
        @php
            $tone = match (true) {
                $event->type === \App\Models\OrderEvent::NOTE => 'gray',
                $event->to_status !== null => $event->to_status->getColor(),
                default => 'gray',
            };
        @endphp
        <li class="bj-tl-item">
            <span class="bj-tl-dot bj-tone-{{ $tone }}"></span>
            <div class="bj-tl-body">
                <div class="bj-tl-head">
                    <span class="bj-tl-title">{{ $event->title() }}</span>
                    <time class="bj-tl-time" datetime="{{ $event->created_at->toIso8601String() }}" title="{{ $event->created_at->format('d M Y, g:i a') }}">
                        {{ $event->created_at->format('d M, g:i a') }}
                    </time>
                </div>
                @if ($event->note)
                    <p class="bj-tl-note">{!! nl2br(e($event->note)) !!}</p>
                @endif
                <p class="bj-tl-by">{{ $event->user?->name ?? ($event->type === \App\Models\OrderEvent::CREATED ? 'Customer' : 'System') }}</p>
            </div>
        </li>
    @empty
        <li class="bj-tl-empty">No history yet.</li>
    @endforelse
</ol>

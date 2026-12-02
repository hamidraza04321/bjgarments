@props(['order'])
@php
    use App\Enums\OrderStatus;

    $journey = OrderStatus::journey();
    $stopped = in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Returned], true);
    $reached = $stopped ? -1 : array_search($order->status, $journey, true);
    $dates = [
        OrderStatus::Pending->value => $order->created_at,
        OrderStatus::Confirmed->value => $order->confirmed_at,
        OrderStatus::Shipped->value => $order->shipped_at,
        OrderStatus::Delivered->value => $order->delivered_at,
    ];
    $icons = [
        OrderStatus::Pending->value => 'heroicon-o-clipboard-document-check',
        OrderStatus::Confirmed->value => 'heroicon-o-check-badge',
        OrderStatus::Shipped->value => 'heroicon-o-truck',
        OrderStatus::Delivered->value => 'heroicon-o-home',
    ];
@endphp
<div {{ $attributes->class('card p-6 sm:p-8') }}>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs text-ink-soft">Status</p>
            <p @class(['heading-display text-2xl', 'text-brand' => $stopped])>{{ $order->status->getLabel() }}</p>
        </div>
        @if ($order->tracking_number)
            <div class="rounded-xl bg-sand/70 px-4 py-2.5 text-sm">
                <span class="text-ink-soft">{{ $order->courier ?: 'Courier' }} tracking:</span>
                <span class="font-semibold">{{ $order->tracking_number }}</span>
            </div>
        @endif
    </div>
    <p class="mt-2 text-sm text-ink-soft">{{ $order->status->customerMessage() }}</p>

    @unless ($stopped)
        <ol class="mt-8 grid grid-cols-4">
            @foreach ($journey as $i => $step)
                @php $done = $i <= $reached; @endphp
                <li class="relative flex flex-col items-center text-center">
                    @if (! $loop->first)
                        <span @class(['absolute top-5 right-1/2 h-0.5 w-full -translate-y-1/2', 'bg-ink' => $done, 'bg-line' => ! $done])></span>
                    @endif
                    <span @class([
                        'relative z-10 flex size-10 items-center justify-center rounded-full ring-4 ring-white transition',
                        'bg-ink text-white' => $done,
                        'bg-sand text-ink-soft' => ! $done,
                        'outline-2 outline-offset-4 outline-brand/40' => $i === $reached,
                    ])>
                        <x-dynamic-component :component="$icons[$step->value]" class="size-5" />
                    </span>
                    <span @class(['mt-3 text-xs font-semibold sm:text-sm', 'text-ink' => $done, 'text-ink-soft' => ! $done])>{{ $step->getLabel() }}</span>
                    @if ($done && $dates[$step->value])
                        <span class="mt-0.5 text-[11px] text-ink-soft">{{ $dates[$step->value]->format('d M') }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    @endunless
</div>

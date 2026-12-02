@php
    /** @var \App\Models\Order $order */
    $order = $getRecord()->loadMissing('items.product');
    $user = auth()->user();
    $showProfit = $user?->can('Update:Product') ?? false;
    $closed = in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Returned], true);
    $profit = $showProfit && ! $closed ? $order->profit() : null;
    $totalLabel = match (true) {
        $closed => 'Order total ('.strtolower($order->status->getLabel()).')',
        $order->payment_status === \App\Enums\PaymentStatus::Paid => 'Total paid',
        default => 'To collect on delivery',
    };
@endphp
<div class="bj-order-items">
    <ul class="bj-oi-list">
        @foreach ($order->items as $item)
            <li class="bj-oi-row">
                <img src="{{ store_image($item->image) }}" alt="" class="bj-oi-img">
                <div class="bj-oi-main">
                    @if ($item->product && $user?->can('view', $item->product))
                        <a href="{{ \App\Filament\Resources\Products\ProductResource::getUrl('edit', ['record' => $item->product]) }}" class="bj-oi-name">{{ $item->product_name }}</a>
                    @else
                        <span class="bj-oi-name">{{ $item->product_name }}</span>
                    @endif
                    <div class="bj-oi-meta">
                        @if ($item->variant_label)
                            <span class="bj-pill">{{ $item->variant_label }}</span>
                        @endif
                        @if ($item->sku)
                            <span>SKU {{ $item->sku }}</span>
                        @endif
                    </div>
                </div>
                <div class="bj-oi-qty">{{ $item->quantity }} × {{ money($item->unit_price) }}</div>
                <div class="bj-oi-total">{{ money($item->line_total) }}</div>
            </li>
        @endforeach
    </ul>

    <dl class="bj-oi-sum">
        <div><dt>Subtotal ({{ $order->itemsCount() }} {{ str('piece')->plural($order->itemsCount()) }})</dt><dd>{{ money($order->subtotal) }}</dd></div>
        @if ((float) $order->discount > 0)
            <div><dt>Discount</dt><dd class="bj-text-green">− {{ money($order->discount) }}</dd></div>
        @endif
        <div><dt>Delivery</dt><dd>{{ (float) $order->shipping > 0 ? money($order->shipping) : 'Free' }}</dd></div>
        <div class="bj-oi-grand"><dt>{{ $totalLabel }}</dt><dd>{{ money($order->total) }}</dd></div>
        @if ($profit !== null)
            <div class="bj-oi-profit"><dt>Profit on goods</dt><dd>{{ money($profit) }}</dd></div>
        @endif
    </dl>
</div>

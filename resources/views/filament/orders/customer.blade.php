@php
    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $customer = $order->customer_id
        ? \App\Models\Customer::query()->withStats()->find($order->customer_id)
        : null;
    $rate = $customer?->successRate();
@endphp
<div class="bj-cust">
    <div class="bj-cust-top">
        <span class="bj-cust-avatar">{{ str($order->customer_name)->explode(' ')->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('') }}</span>
        <div>
            <p class="bj-cust-name">{{ $order->customer_name }}</p>
            <p class="bj-cust-sub">{{ $order->city }}</p>
        </div>
    </div>

    <div class="bj-cust-links">
        <a href="tel:{{ $order->phone }}" class="bj-cust-link">
            <x-filament::icon icon="heroicon-o-phone" class="bj-icon-sm" /> {{ $order->phone }}
        </a>
        <a href="{{ $order->whatsappUrl() }}" target="_blank" rel="noopener" class="bj-cust-link bj-cust-wa">
            <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="bj-icon-sm" /> WhatsApp
        </a>
    </div>

    <div class="bj-cust-block">
        <p class="bj-cust-label">Deliver to</p>
        <p>{{ $order->address }}<br>{{ $order->city }}</p>
        @if ($order->email)
            <p class="bj-cust-sub">{{ $order->email }}</p>
        @endif
    </div>

    @if ($customer)
        <div class="bj-cust-stats">
            <div><strong>{{ $customer->orders_count }}</strong><span>{{ str('order')->plural($customer->orders_count) }}</span></div>
            <div><strong>{{ $customer->delivered_count }}</strong><span>delivered</span></div>
            <div><strong @class(['bj-text-red' => $customer->failed_count > 0])>{{ $customer->failed_count }}</strong><span>cancelled / returned</span></div>
        </div>

        @if ($customer->is_blocked)
            <p class="bj-cust-alert bj-alert-red">
                <x-filament::icon icon="heroicon-o-no-symbol" class="bj-icon-sm" />
                Blocked{{ $customer->blocked_reason ? ': '.$customer->blocked_reason : '' }}
            </p>
        @elseif ($rate !== null && $rate < 50)
            <p class="bj-cust-alert bj-alert-amber">
                <x-filament::icon icon="heroicon-o-exclamation-triangle" class="bj-icon-sm" />
                Only {{ $rate }}% of this customer's orders were delivered. Confirm carefully.
            </p>
        @elseif ($customer->orders_count === 1)
            <p class="bj-cust-alert bj-alert-blue">
                <x-filament::icon icon="heroicon-o-sparkles" class="bj-icon-sm" />
                First order from this customer.
            </p>
        @endif

        @if ($customer->notes)
            <p class="bj-cust-note">{{ $customer->notes }}</p>
        @endif

        @can('view', $customer)
            <a href="{{ \App\Filament\Resources\Customers\CustomerResource::getUrl('edit', ['record' => $customer]) }}" class="bj-cust-more">
                View customer <x-filament::icon icon="heroicon-o-arrow-right" class="bj-icon-sm" />
            </a>
        @endcan
    @endif
</div>

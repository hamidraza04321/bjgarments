@php
    $store = \App\Support\Brand::name();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $orders->count() === 1 ? 'Slip '.$orders->first()->order_number : $orders->count().' packing slips' }}</title>
    <style>
        @page { size: A5; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 13px/1.45 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #111827; background: #eef1f5; }
        .toolbar { position: sticky; top: 0; display: flex; justify-content: space-between; align-items: center; padding: 12px 20px; background: #0f172a; color: #fff; font-size: 14px; }
        .toolbar button { padding: 8px 18px; border: 0; border-radius: 999px; background: #e11d48; color: #fff; font-weight: 600; cursor: pointer; }
        .slip { width: 148mm; min-height: 200mm; margin: 20px auto; padding: 10mm; background: #fff; box-shadow: 0 6px 24px rgba(15, 23, 42, .12); page-break-after: always; break-after: page; }
        .slip:last-child { page-break-after: auto; break-after: auto; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 10px; border-bottom: 2px solid #111827; }
        .brand { display: flex; align-items: center; gap: 8px; }
        .mark { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 8px; background: #111827; color: #fff; font: 700 14px Georgia, serif; }
        .brand b { display: block; font-size: 16px; }
        .brand small, .muted { color: #6b7280; font-size: 11px; }
        .num { text-align: right; }
        .num b { display: block; font-size: 18px; letter-spacing: .02em; }
        .grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 14px; margin-top: 14px; }
        .box { padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; }
        .label { margin-bottom: 4px; font-size: 10px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: #6b7280; }
        .to { font-size: 15px; font-weight: 700; }
        .addr { margin-top: 2px; font-size: 14px; }
        .phone { margin-top: 6px; font-size: 16px; font-weight: 700; letter-spacing: .03em; }
        .cod { display: flex; flex-direction: column; justify-content: center; text-align: center; border: 2px solid #111827; }
        .cod .amount { font-size: 24px; font-weight: 800; }
        table { width: 100%; margin-top: 14px; border-collapse: collapse; }
        th { padding: 6px 4px; border-bottom: 1px solid #111827; font-size: 10px; letter-spacing: .08em; text-transform: uppercase; text-align: left; color: #374151; }
        td { padding: 7px 4px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
        .r { text-align: right; white-space: nowrap; }
        .totals { width: 55%; margin: 10px 0 0 auto; }
        .totals div { display: flex; justify-content: space-between; padding: 2px 4px; }
        .totals .grand { margin-top: 4px; padding-top: 6px; border-top: 1px solid #111827; font-size: 15px; font-weight: 800; }
        .note { margin-top: 12px; padding: 8px 10px; border-left: 3px solid #e11d48; background: #f9fafb; font-size: 12px; }
        .foot { margin-top: 18px; padding-top: 10px; border-top: 1px dashed #9ca3af; text-align: center; font-size: 11px; color: #6b7280; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .slip { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span>{{ $orders->count() }} {{ \Illuminate\Support\Str::plural('slip', $orders->count()) }} ready</span>
        <button type="button" onclick="window.print()">Print</button>
    </div>

    @foreach ($orders as $order)
        <section class="slip">
            <div class="head">
                <div class="brand">
                    <span class="mark">{{ \App\Support\Brand::initials() }}</span>
                    <div>
                        <b>{{ $store }}</b>
                        <small>{{ config('store.contact.phone') }} · {{ config('store.contact.address') }}</small>
                    </div>
                </div>
                <div class="num">
                    <span class="muted">Order</span>
                    <b>{{ $order->order_number }}</b>
                    <span class="muted">{{ $order->created_at->format('d M Y') }}</span>
                </div>
            </div>

            <div class="grid">
                <div class="box">
                    <div class="label">Deliver to</div>
                    <div class="to">{{ $order->customer_name }}</div>
                    <div class="addr">{{ $order->address }}</div>
                    <div class="addr"><strong>{{ $order->city }}</strong></div>
                    <div class="phone">{{ $order->phone }}</div>
                </div>
                <div class="box cod">
                    @if ($order->payment_status === \App\Enums\PaymentStatus::Paid)
                        <div class="label">Paid</div>
                        <div class="amount">{{ money(0) }}</div>
                        <div class="muted">Nothing to collect</div>
                    @else
                        <div class="label">Cash on delivery</div>
                        <div class="amount">{{ money($order->total) }}</div>
                        <div class="muted">Collect from customer</div>
                    @endif
                    @if ($order->courier)
                        <div class="muted" style="margin-top:6px">{{ $order->courier }} {{ $order->tracking_number }}</div>
                    @endif
                </div>
            </div>

            <table>
                <thead>
                    <tr><th>Item</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Total</th></tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>
                                {{ $item->product_name }}
                                @if ($item->variant_label || $item->sku)
                                    <div class="muted">{{ collect([$item->variant_label, $item->sku])->filter()->implode(' · ') }}</div>
                                @endif
                            </td>
                            <td class="r">{{ $item->quantity }}</td>
                            <td class="r">{{ money($item->unit_price) }}</td>
                            <td class="r">{{ money($item->line_total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="totals">
                <div><span>Subtotal</span><span>{{ money($order->subtotal) }}</span></div>
                @if ((float) $order->discount > 0)
                    <div><span>Discount</span><span>− {{ money($order->discount) }}</span></div>
                @endif
                <div><span>Delivery</span><span>{{ (float) $order->shipping > 0 ? money($order->shipping) : 'Free' }}</span></div>
                <div class="grand"><span>Total</span><span>{{ money($order->total) }}</span></div>
            </div>

            @if ($order->notes)
                <div class="note"><strong>Customer note:</strong> {{ $order->notes }}</div>
            @endif

            <div class="foot">
                Thank you for shopping with {{ $store }}! Questions? WhatsApp {{ config('store.contact.phone') }}
            </div>
        </section>
    @endforeach

    <script>
        window.addEventListener('load', () => setTimeout(() => window.print(), 300));
    </script>
</body>
</html>

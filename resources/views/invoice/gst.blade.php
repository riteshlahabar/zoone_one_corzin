@php
    use App\Support\IstDate;
    use App\Support\Money;
    $rs = fn (int $paise) => 'Rs. ' . Money::fromPaise($paise)->format(false);
    $seller = $order->seller;
    $hasDiscount = (int) $order->discount_paise > 0;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11px; color: #1d2433; margin: 0; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .muted { color: #6b7280; }
        .row { width: 100%; margin-bottom: 14px; }
        .row td { vertical-align: top; width: 50%; }
        table.lines { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.lines th { background: #eef0fb; text-align: left; padding: 6px; font-size: 10px; }
        table.lines td { border-bottom: 1px solid #e5e7eb; padding: 6px; }
        .r { text-align: right; }
        table.totals { width: 45%; margin-left: 55%; border-collapse: collapse; margin-top: 10px; }
        table.totals td { padding: 4px 6px; }
        .grand td { border-top: 2px solid #1d2433; font-weight: bold; font-size: 13px; }
        .foot { margin-top: 24px; font-size: 9px; color: #6b7280; }
    </style>
</head>
<body>
    <table class="row">
        <tr>
            <td>
                <h1>{{ $registered ? 'Tax Invoice' : 'Bill of Supply' }}</h1>
                <div class="muted">Invoice no. {{ $order->order_number }}</div>
                <div class="muted">Date {{ IstDate::date($order->placed_at) }}</div>
            </td>
            <td class="r">
                <strong>{{ $seller->store_name }}</strong><br>
                {{ $seller->address_line }}<br>
                {{ $seller->city }}, {{ $seller->state }} {{ $seller->pincode }}<br>
                @if ($registered) GSTIN: {{ $order->seller_gstin }} @else Not registered under GST @endif
            </td>
        </tr>
    </table>

    <table class="row">
        <tr>
            <td>
                <strong>Bill to</strong><br>
                {{ $order->delivery_name ?: $order->customer?->name }}<br>
                @if ($order->delivery_address_line)
                    {{ $order->delivery_address_line }}<br>{{ $order->delivery_city }} {{ $order->delivery_pincode }}
                @else
                    Collected from the store
                @endif
            </td>
            <td class="r">
                @if ($registered)
                    Supply: {{ $interState ? 'Inter-state (IGST)' : 'Intra-state (CGST + SGST)' }}<br>
                @endif
                Sold via {{ \App\Support\BusinessName::current() }} marketplace
            </td>
        </tr>
    </table>

    <table class="lines">
        <thead>
            <tr>
                <th>#</th><th>Item</th><th>HSN/SAC</th><th class="r">Qty</th><th class="r">Rate (incl.)</th>
                @if ($hasDiscount)<th class="r">Discount</th>@endif
                @if ($registered)<th class="r">Taxable</th><th class="r">GST</th><th class="r">GST amt</th>@endif
                <th class="r">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->lines as $i => $line)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $line->item_name }} <span class="muted">({{ $line->unit_label }})</span></td>
                    <td>{{ $line->hsn_code ?: '—' }}</td>
                    <td class="r">{{ $line->quantity }}</td>
                    <td class="r">{{ $rs((int) $line->unit_price_paise) }}</td>
                    @if ($hasDiscount)<td class="r">- {{ $rs((int) $line->discount_paise) }}</td>@endif
                    @if ($registered)
                        <td class="r">{{ $rs((int) $line->taxable_paise) }}</td>
                        <td class="r">{{ rtrim(rtrim(number_format($line->gst_rate_bps / 100, 2), '0'), '.') }}%</td>
                        <td class="r">{{ $rs((int) $line->gst_paise) }}</td>
                    @endif
                    <td class="r">{{ $rs((int) $line->line_total_paise - (int) $line->discount_paise) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        @if ($registered)
            <tr><td>Taxable value</td><td class="r">{{ $rs($taxablePaise) }}</td></tr>
            @if ($interState)
                <tr><td>IGST</td><td class="r">{{ $rs($gstPaise) }}</td></tr>
            @else
                <tr><td>CGST</td><td class="r">{{ $rs($cgstPaise) }}</td></tr>
                <tr><td>SGST</td><td class="r">{{ $rs($sgstPaise) }}</td></tr>
            @endif
        @endif
        <tr><td>Items total</td><td class="r">{{ $rs((int) $order->items_total_paise) }}</td></tr>
        @if ($hasDiscount)
            <tr><td>Coupon {{ $order->coupon_code }} (by the store)</td><td class="r">- {{ $rs((int) $order->discount_paise) }}</td></tr>
        @endif
        <tr><td>Delivery</td><td class="r">{{ \App\Support\DeliveryText::collected($order->delivery_type, $order->deliveryFee()) ?? $rs((int) $order->delivery_fee_paise) }}</td></tr>
        <tr class="grand"><td>Total paid</td><td class="r">{{ $rs((int) $order->grand_total_paise) }}</td></tr>
    </table>

    {{-- Products refunded after this invoice was issued; the figures above stay as sold. --}}
    @if ($refund ?? null)
        @foreach ($order->approvedRefunds() as $request)
        <table class="lines">
            <thead>
                <tr>
                    <th>Refunded {{ IstDate::date($request->decided_at) }}</th><th class="r">Qty</th>
                    @if ($registered)<th class="r">GST in it</th>@endif
                    <th class="r">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach (\App\Support\Refund\RefundQuote::for($order, $request)->lines as $refunded)
                    <tr>
                        <td>{{ $refunded->name }}</td>
                        <td class="r">{{ $refunded->qty }}</td>
                        @if ($registered)<td class="r">{{ $rs($refunded->gstPaise) }}</td>@endif
                        <td class="r">- {{ $rs($refunded->amountPaise) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @endforeach
        <table class="totals">
            @unless ($refund->deliveryFee->isZero())
                <tr><td>Delivery refunded</td><td class="r">- {{ $rs($refund->deliveryFee->toPaise()) }}</td></tr>
            @endunless
            <tr><td>Total refunded</td><td class="r">- {{ $rs($order->refundedAmount()->toPaise()) }}</td></tr>
            <tr class="grand"><td>Paid after refund</td><td class="r">{{ $rs((int) $order->grand_total_paise - $order->refundedAmount()->toPaise()) }}</td></tr>
        </table>
    @endif

    <div class="foot">
        Prices include GST where applicable.
        @if ($hasDiscount) The store's discount is given on this invoice, so taxable value and GST are on the discounted amount. @endif This is a computer-generated invoice and needs no signature.
        Issued by {{ $seller->store_name }} through the {{ \App\Support\BusinessName::current() }} marketplace.
    </div>
</body>
</html>

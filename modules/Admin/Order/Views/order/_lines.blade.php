@php
    use App\Support\Money;
@endphp
{{-- Every figure here is the snapshot taken at placement, never today's
     catalog: a later price or commission edit must not rewrite what the
     customer was charged or what the store was owed. --}}
<div class="table-responsive">
    <table class="table table-bordernone">
        <thead class="bg-light">
            <tr>
                <th scope="col">Item</th>
                <th scope="col">Unit</th>
                <th scope="col" class="text-end">Price</th>
                <th scope="col" class="text-center">Qty</th>
                <th scope="col" class="text-end">Line total</th>
                <th scope="col" class="text-end">Commission</th>
            </tr>
        </thead>
        <tbody>
            @php $refund = $order->refundGiven(); @endphp
            @foreach ($order->lines as $line)
                <tr>
                    <td>
                        {{ $line->item_name }}
                        @if ($refunded = $refund?->line($line))
                            <span class="badge badge-light-danger d-inline-block">Refunded &times; {{ $refunded->qty }}: {{ $refunded->amount()->format() }}</span>
                        @endif
                        @if ($line->sku)
                            <span class="f-light f-12 d-block">{{ $line->sku }}</span>
                        @endif
                    </td>
                    <td>{{ $line->unit_label }}</td>
                    <td class="text-end">{{ $line->unitPrice()->format() }}</td>
                    <td class="text-center">{{ $line->quantity }}</td>
                    <td class="text-end">{{ $line->lineTotal()->format() }}</td>
                    <td class="text-end">
                        {{ $line->commission()->format() }}
                        <span class="f-light f-12 d-block">
                            {{ $line->commissionRatePercent() }}
                            @if ((int) $line->commission_flat_fee_paise > 0)
                                + {{ Money::fromPaise((int) $line->commission_flat_fee_paise)->format() }}
                            @endif
                        </span>
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="text-end f-light">Items</td>
                <td class="text-end">{{ $order->itemsTotal()->format() }}</td>
                <td></td>
            </tr>
            @unless ($order->discount()->isZero())
                <tr>
                    <td colspan="4" class="text-end f-light">Seller coupon {{ $order->coupon_code }}</td>
                    <td class="text-end">&minus; {{ $order->discount()->format() }}</td>
                    <td></td>
                </tr>
            @endunless
            <tr>
                <td colspan="4" class="text-end f-light">Delivery</td>
                <td class="text-end">{{ $order->deliveryFee()->format() }}</td>
                <td></td>
            </tr>
            <tr>
                <td colspan="4" class="text-end f-w-600">Customer paid</td>
                <td class="text-end f-w-600">{{ $order->grandTotal()->format() }}</td>
                <td></td>
            </tr>
            @if ($refund)
                <tr>
                    <td colspan="4" class="text-end text-danger">Refunded{{ $refund->deliveryFee->isZero() ? '' : ', delivery included' }}</td>
                    <td class="text-end text-danger">&minus; {{ $order->refundedAmount()->format() }}</td>
                    <td></td>
                </tr>
            @endif
        </tfoot>
    </table>
</div>

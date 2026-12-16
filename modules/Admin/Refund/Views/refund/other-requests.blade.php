{{-- The order's other refund requests, so the admin sees what was already decided. Expects: $order, $others --}}
@php
    use App\Support\IstDate;
    use App\Support\Refund\RefundQuote;
@endphp
<div class="card">
    <div class="card-header pb-0">
        <h5 class="mb-1">Other requests on this order</h5>
        <p class="f-light mb-0">Refunded so far {{ $order->refundedAmount()->format() }} of {{ $order->grandTotal()->format() }} paid</p>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light">
                    <tr><th>Request</th><th>Products</th><th>Status</th><th class="text-end">Refunded</th></tr>
                </thead>
                <tbody>
                    @foreach ($others as $other)
                        <tr wire:key="other-{{ $other->id }}">
                            <td>
                                <a href="{{ route('admin.refund.show', ['id' => $other->id]) }}" wire:navigate>#{{ $other->id }}</a>
                                <span class="f-light f-12 d-block">{{ IstDate::dateTime($other->created_at) }}</span>
                            </td>
                            <td>{{ RefundQuote::for($order, $other)->products() }}</td>
                            <td>
                                <span class="badge badge-light-{{ $other->status->colour() }}">{{ $other->status->label() }}</span>
                                @if ($other->decision_note)
                                    <span class="f-light f-12 d-block">{{ $other->decision_note }}</span>
                                @endif
                            </td>
                            <td class="text-end">{{ $other->approvedAmount()?->format() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

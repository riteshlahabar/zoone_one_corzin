{{-- What the booking costs and how it was paid. Expects: $booking (with dishes, payments) --}}
@php
    use App\Enums\TableBookingStatus;
    $bill = \App\TableBooking\TableBookingBill::of($booking);
@endphp
@if ((int) $booking->total_paise > 0)
    <section class="panel" data-table-payment>
        <h2>{{ $booking->with_food ? 'Food ordered with your table' : 'Table booking charge' }}</h2>
        <ul class="bill">
            @if ($booking->with_food)
                @foreach ($booking->dishes as $dish)
                    <li><span>{{ $dish->name }} × {{ $dish->quantity }}</span><span>{{ $dish->lineTotal()->format() }}</span></li>
                @endforeach
                <li><span>Food total (no table charge)</span><span>{{ $bill->total()->format() }}</span></li>
            @else
                <li><span>Table only – booking charge</span><span>{{ $bill->total()->format() }}</span></li>
            @endif
        </ul>
        @if ($booking->status === TableBookingStatus::PendingPayment)
            <p class="notice" style="margin-top:14px">Not paid yet. Pay within 30 minutes of booking or it is cancelled.</p>
            <div class="actions"><a class="btn primary" href="{{ route('customer.pay', ['reference' => $booking->reference]) }}" data-table-pay>Pay {{ $bill->total()->format() }}</a></div>
        @else
            <p class="lead" style="margin:12px 0 0" data-table-paid>{{ $bill->forCustomer() }}@if ($bill->isPaid() && $canCancel) Cancelling refunds it in full.@endif</p>
        @endif
    </section>
@endif

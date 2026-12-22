{{-- Detail rows: what the customer paid, and the dishes ordered with the table. Expects: $booking (dishes, payments) --}}
@php($bill = \App\TableBooking\TableBookingBill::of($booking))
<tr><th scope="row" class="f-light">Payment</th><td data-table-booking-payment>{{ $bill->summary() }}</td></tr>
@if ($booking->with_food)
    <tr>
        <th scope="row" class="f-light">Food ordered</th>
        <td data-table-booking-dishes>
            @foreach ($booking->dishes as $dish)
                <div class="d-flex justify-content-between gap-3"><span class="text-break">{{ $dish->name }} × {{ $dish->quantity }}</span><span class="text-nowrap">{{ $dish->lineTotal()->format() }}</span></div>
            @endforeach
            <div class="d-flex justify-content-between gap-3 fw-bold border-top mt-1 pt-1"><span>Food total</span><span class="text-nowrap">{{ $bill->total()->format() }}</span></div>
        </td>
    </tr>
@endif

{{-- Field::view('preview', …) on SettlementRun.

     What the run is about to claim money for. The select and the date inputs
     bind deferred, so the button is what syncs them and re-renders; $refresh
     needs no method on the component. --}}
@php
    use App\Models\Booking;
    use App\Support\IstDate;
    use App\Support\Money;

    $draft = $this->draft();
    $sales = $draft->sales;
    $bookings = $sales->whereInstanceOf(Booking::class)->count();
    $orders = $sales->count() - $bookings;
    $contents = collect([
        $orders > 0 ? $orders.' '.Str::plural('order', $orders) : null,
        $bookings > 0 ? $bookings.' '.Str::plural('booking', $bookings) : null,
    ])->filter()->implode(' and ');
@endphp
<div class="d-flex flex-column gap-2">
    <button type="button" class="btn btn-outline-secondary btn-sm align-self-start" wire:click="$refresh"
        wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="$refresh">Preview this period</span>
        <span wire:loading wire:target="$refresh">Reading sales…</span>
    </button>

    @if ($sales->isEmpty())
        <small class="form-text f-light mb-0">
            Choose a store and a finished period, then preview. Only delivered orders
            and completed bookings paid online that no settlement has already claimed are counted.
        </small>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-bordernone align-middle mb-2">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Order or booking</th>
                        <th scope="col">Delivered or completed</th>
                        <th scope="col" class="text-end">Sale</th>
                        <th scope="col" class="text-end">Commission</th>
                        <th scope="col" class="text-end">To the store</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sales->values() as $i => $sale)
                        @php
                            $isBooking = $sale instanceof Booking;
                            $line = $draft->lines[$i];
                        @endphp
                        <tr wire:key="preview-{{ $isBooking ? 'booking' : 'order' }}-{{ $sale->id }}">
                            <td>{{ $isBooking ? $sale->reference : $sale->order_number }}</td>
                            <td>{{ IstDate::dateTime($isBooking ? $sale->completed_at : $sale->delivered_at) }}</td>
                            <td class="text-end">{{ Money::fromPaise($line['gross_paise'])->format() }}</td>
                            <td class="text-end">{{ Money::fromPaise($line['commission_paise'])->format() }}</td>
                            <td class="text-end">{{ Money::fromPaise($line['net_paise'])->format() }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="f-w-600">
                        <td colspan="4">
                            {{ $contents }}
                        </td>
                        <td class="text-end">{{ $draft->share()->format() }}</td>
                    </tr>
                    @if ($draft->reduction()->toPaise() > 0)
                        <tr>
                            <td colspan="4">Less: already withdrawn, waiting to be paid, or commission owed</td>
                            <td class="text-end">&minus; {{ $draft->reduction()->format() }}</td>
                        </tr>
                        <tr class="f-w-600">
                            <td colspan="4">To pay now</td>
                            <td class="text-end">{{ $draft->payable()->format() }}</td>
                        </tr>
                    @endif
                </tfoot>
            </table>
        </div>

        <small class="form-text f-light mb-0">
            Each sale’s figures are the ones saved when it was placed, less any refunded product. Cash orders and
            bookings paid to the store are not here, because the store already has that money.
        </small>
    @endif
</div>

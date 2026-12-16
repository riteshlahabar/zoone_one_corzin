{{-- Field::view('preview', …) on SettlementRun.

     What the run is about to claim money for. The select and the date inputs
     bind deferred, so the button is what syncs them and re-renders; $refresh
     needs no method on the component. --}}
@php
    use App\Support\IstDate;

    $orders = $this->preview();
@endphp
<div class="d-flex flex-column gap-2">
    <button type="button" class="btn btn-outline-secondary btn-sm align-self-start" wire:click="$refresh"
        wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="$refresh">Preview this period</span>
        <span wire:loading wire:target="$refresh">Reading orders…</span>
    </button>

    @if ($orders->isEmpty())
        <small class="form-text f-light mb-0">
            Choose a store and a finished period, then preview. Only delivered orders
            that no settlement has already claimed are counted.
        </small>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-bordernone align-middle mb-2">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Order</th>
                        <th scope="col">Delivered</th>
                        <th scope="col" class="text-end">Sale</th>
                        <th scope="col" class="text-end">Commission</th>
                        <th scope="col" class="text-end">To the store</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr wire:key="preview-{{ $order->id }}">
                            <td>{{ $order->order_number }}</td>
                            <td>{{ IstDate::dateTime($order->delivered_at) }}</td>
                            <td class="text-end">{{ $order->itemsTotal()->format() }}</td>
                            <td class="text-end">{{ $order->commissionTotal()->format() }}</td>
                            <td class="text-end">{{ $order->sellerPayout()->format() }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="f-w-600">
                        <td colspan="4">
                            {{ $orders->count() }} {{ Str::plural('order', $orders->count()) }}
                        </td>
                        <td class="text-end">{{ $this->previewNet()->format() }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <small class="form-text f-light mb-0">
            Each figure is the one saved when the order was placed, never worked out again, so
            this total is exactly what the store’s earnings statement already shows.
        </small>
    @endif
</div>

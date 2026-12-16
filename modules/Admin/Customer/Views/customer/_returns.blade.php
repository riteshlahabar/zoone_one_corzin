{{-- Every return this customer asked for, across all stores. Admin only.
     Expects: $returns (paginator of RefundRequest) --}}
@php
    use App\Support\IstDate;
@endphp
<div class="container-fluid">
    <div class="card" data-customer-returns>
        <div class="card-header pb-0"><h5 class="mb-0">Returns</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Store</th>
                            <th scope="col">Order</th>
                            <th scope="col">Products</th>
                            <th scope="col">Reason</th>
                            <th scope="col">Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($returns as $return)
                            <tr wire:key="return-{{ $return->id }}">
                                <td>{{ IstDate::date($return->created_at) }}</td>
                                <td>{{ $return->seller?->store_name }}</td>
                                <td>
                                    <a href="{{ route('admin.refund.show', ['id' => $return->id]) }}" wire:navigate>{{ $return->order?->order_number }}</a>
                                </td>
                                <td>
                                    @forelse ($return->lines as $line)
                                        <div>{{ $line->orderLine?->item_name }} &times; {{ $line->qty }}</div>
                                    @empty
                                        {{-- Requests from before 11-12-2026 cover the whole order. --}}
                                        @foreach ($return->order?->lines ?? [] as $line)
                                            <div>{{ $line->item_name }} &times; {{ $line->quantity }}</div>
                                        @endforeach
                                    @endforelse
                                </td>
                                <td>{{ $return->reason->label() }}</td>
                                <td><span class="badge badge-light-{{ $return->status->colour() }}">{{ $return->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="f-light">No returns.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('crud.pagination', ['rows' => $returns])
        </div>
    </div>
</div>

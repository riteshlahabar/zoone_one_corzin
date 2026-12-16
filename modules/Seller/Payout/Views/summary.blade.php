{{-- Read-only. Every figure comes from the snapshot columns on delivered
     orders and completed bookings, so this screen cannot disagree with the Completed queue. --}}
<div class="container-fluid">
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <span class="f-light f-12">{{ $thisMonthLabel }}</span>
                    <h4 class="mt-1 mb-0 txt-success">{{ $thisMonth->net->format() }}</h4>
                    <span class="f-12 f-light d-block mt-2">
                        {{ $thisMonth->countLabel() }}
                    </span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <span class="f-light f-12">{{ $lastMonthLabel }}</span>
                    <h4 class="mt-1 mb-0">{{ $lastMonth->net->format() }}</h4>
                    <span class="f-12 f-light d-block mt-2">
                        {{ $lastMonth->countLabel() }}
                    </span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <span class="f-light f-12">Lifetime earnings</span>
                    <h4 class="mt-1 mb-0">{{ $lifetime->net->format() }}</h4>
                    <span class="f-12 f-light d-block mt-2">
                        on {{ $lifetime->sales()->format() }} of sales
                    </span>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <span class="f-light f-12">ZooneOne commission</span>
                    <h4 class="mt-1 mb-0">{{ $thisMonth->commission->format() }}</h4>
                    <span class="f-12 f-light d-block mt-2">this month, already deducted above</span>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5>Last {{ count($months) }} months</h5>
                        <span class="f-light f-12">Delivered orders and completed bookings, by Indian calendar month</span>
                    </div>
                    <a class="btn btn-primary" href="{{ route('seller.payout.statements') }}" wire:navigate>
                        Order-by-order statement
                    </a>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordernone align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Month</th>
                                    <th scope="col" class="text-end">Orders</th>
                                    <th scope="col" class="text-end">Bookings</th>
                                    <th scope="col" class="text-end">Sales</th>
                                    <th scope="col" class="text-end">Commission</th>
                                    <th scope="col" class="text-end">Your earnings</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($months as $month)
                                    <tr>
                                        <td>{{ $month['label'] }}</td>
                                        <td class="text-end">{{ $month['totals']->orders }}</td>
                                        <td class="text-end">{{ $month['totals']->bookings }}</td>
                                        <td class="text-end">{{ $month['totals']->sales()->format() }}</td>
                                        <td class="text-end">{{ $month['totals']->commission->format() }}</td>
                                        <td class="text-end fw-bold">{{ $month['totals']->net->format() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer f-12 f-light">
                    @if ($lifetime->isEmpty())
                        No delivered orders or completed bookings yet, so there is nothing to settle. An order
                        counts here the moment you mark it delivered, a booking the moment you complete it.
                    @else
                        Earnings are counted on delivery or on booking completion. Sales are what customers
                        paid, with the delivery and visit fees you keep; sales less commission are your earnings.
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Read-only. Every figure comes from the snapshot columns on delivered
     orders, completed bookings, and hotel stays and table bookings on the wallet, so this screen cannot disagree with the Completed queue. --}}
@php($what = $orders && $bookings ? 'Delivered orders and completed bookings' : ($bookings ? 'Completed bookings' : ($tables ? 'Delivered orders and table bookings' : 'Delivered orders')))
@php($completion = $stays ? 'after check-out' : 'on booking completion')
<div class="container-fluid">
    <div class="statgrid">
        <x-panel.stat-card :label="$thisMonthLabel" :value="$thisMonth->net->format()" icon="fa-wallet"
            tone="success" :hint="$thisMonth->countLabel('', $bookings)" />
        <x-panel.stat-card :label="$lastMonthLabel" :value="$lastMonth->net->format()" icon="fa-calendar-check"
            tone="info" :hint="$lastMonth->countLabel('', $bookings)" />
        <x-panel.stat-card label="Lifetime earnings" :value="$lifetime->net->format()" icon="fa-sack-dollar"
            tone="primary" :hint="'on '.$lifetime->sales()->format().' of sales'" />
        <x-panel.stat-card label="ZooneOne commission" :value="$thisMonth->commission->format()" icon="fa-percent"
            tone="danger" hint="this month, already deducted above" />
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5>Last {{ count($months) }} months</h5>
                        <span class="f-light f-12">{{ $what }}, by Indian calendar month</span>
                    </div>
                    @if ($orders)
                        <a class="btn btn-primary" href="{{ route('seller.payout.statements') }}" wire:navigate>
                            Order-by-order statement
                        </a>
                    @endif
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordernone align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Month</th>
                                    @if ($orders)
                                        <th scope="col" class="text-end">Orders</th>
                                    @endif
                                    @if ($bookings)
                                        <th scope="col" class="text-end">Bookings</th>
                                    @endif
                                    <th scope="col" class="text-end">Sales</th>
                                    <th scope="col" class="text-end">Commission</th>
                                    <th scope="col" class="text-end">Your earnings</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($months as $month)
                                    <tr>
                                        <td>{{ $month['label'] }}</td>
                                        @if ($orders)
                                            <td class="text-end">{{ $month['totals']->orders }}</td>
                                        @endif
                                        @if ($bookings)
                                            <td class="text-end">{{ $month['totals']->bookings }}</td>
                                        @endif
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
                    @if ($lifetime->isEmpty() && $lifetime->net->isZero())
                        No {{ Str::lower($what) }} yet, so there is nothing to settle.
                        @if ($orders) An order counts here the moment you mark it delivered. @endif
                        @if ($bookings) A booking counts here {{ $stays ? 'after its check-out time' : 'the moment you complete it' }}. @endif
                    @else
                        Earnings are counted {{ $orders && $bookings ? 'on delivery or '.$completion : ($bookings ? $completion : ($tables ? 'on delivery, or for a paid table booking when you mark it completed or no-show' : 'on delivery')) }}.
                        @if ($stays)
                            Sales are what customers paid; sales less commission are your earnings.
                        @else
                        Sales are what customers paid, with the {{ $orders && $bookings ? 'delivery and visit fees' : ($bookings ? 'visit fees' : 'delivery fees') }}
                        you keep; sales less commission are your earnings.
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

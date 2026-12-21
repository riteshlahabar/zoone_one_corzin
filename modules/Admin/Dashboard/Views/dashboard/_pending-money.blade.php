@php
    use App\Support\IstDate;
@endphp
{{-- Payments and refunds waiting on the admin, as of now. Display only: every
     link opens the screen where the money is already handled. --}}
<h6 class="mt-3 mb-2 f-light text-uppercase">Payments and refunds waiting for you</h6>
<p class="f-light f-12 mb-2">As of now, whatever period is chosen above.</p>
<div class="statgrid">
    @foreach ($pendingTiles as $tile)
        <x-panel.stat-card :label="$tile['label']" :value="$tile['value']" :hint="$tile['hint']"
            :icon="$tile['icon']" :tone="$tile['tone']" :href="$tile['href']" />
    @endforeach
</div>

<div class="row">
    <div class="col-12 col-xl-6">
        <div class="card">
            <div class="card-header pb-0">
                <h5 class="mb-0">Oldest pending settlements</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Store</th>
                                <th scope="col" class="text-end">To pay</th>
                                <th scope="col">Created</th>
                                <th scope="col" class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pendingPayouts as $payout)
                                <tr wire:key="pending-payout-{{ $payout->id }}">
                                    <td class="f-w-600">{{ $payout->seller?->store_name ?? '—' }}</td>
                                    <td class="text-end text-nowrap">{{ $payout->net()->format() }}</td>
                                    <td class="text-nowrap">{{ IstDate::date($payout->created_at) }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.payout.show', ['id' => $payout->id]) }}" class="btn btn-primary btn-xs" wire:navigate>Open</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="f-light">Nothing pending. Every settlement is paid.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="card">
            <div class="card-header pb-0">
                <h5 class="mb-0">Oldest refund requests</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Order</th>
                                <th scope="col" class="text-end">Requested</th>
                                <th scope="col">Raised</th>
                                <th scope="col" class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pendingRefunds as $refund)
                                <tr wire:key="pending-refund-{{ $refund->id }}">
                                    <td>
                                        <span class="f-w-600">{{ $refund->order?->order_number ?? '—' }}</span>
                                        <span class="f-light f-12 d-block">{{ $refund->seller?->store_name }}</span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        {{ $refund->refundFigure()?->format() ?? '—' }}
                                        <span class="f-light f-12 d-block">{{ $refund->isSentButNotRecorded() ? 'Sent, approval not finished' : 'Not approved yet' }}</span>
                                    </td>
                                    <td class="text-nowrap">{{ IstDate::date($refund->created_at) }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.refund.show', ['id' => $refund->id]) }}" class="btn btn-primary btn-xs" wire:navigate>Review</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="f-light">Nothing pending. No refund request is waiting for a decision.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@php
    use App\Support\IstDate;
@endphp
<div class="container-fluid">
    <div class="row g-3">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Revenue model</h5></div>
                <div class="card-body">
                    <form wire:submit="saveModel" novalidate data-revenue-model>
                        @foreach ($models as $value => $label)
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" id="rm-{{ $value }}" value="{{ $value }}" wire:model="revenueModel">
                                <label class="form-check-label" for="rm-{{ $value }}">{{ $label }}</label>
                            </div>
                        @endforeach
                        @error('revenueModel') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        <button type="submit" class="btn btn-primary btn-sm mt-2">Save revenue model</button>
                    </form>
                    <hr>
                    {{-- Point 71: commission fields only where the model charges commission. --}}
                    @if (($store->revenue_model ?? \App\Enums\RevenueModel::SubscriptionCommission)->chargesCommission())
                        <p class="f-light f-12 mb-1">Commission this store pays now</p>
                        <ul class="mb-0">
                            @forelse ($rates as $r)
                                <li>{{ $r['category'] }}: {{ $r['label'] }}</li>
                            @empty
                                <li>Not set</li>
                            @endforelse
                        </ul>
                        <a href="{{ route('admin.seller.commission', ['id' => $store->id]) }}" class="f-12" wire:navigate>Set a store commission override</a>
                    @else
                        <p class="mb-0" data-no-commission>Subscription only: this store pays 0% commission.</p>
                    @endif
                    <p class="f-light f-12 mt-2 mb-0">A change applies to new orders and bookings from now on; past subscriptions, commissions and orders are kept as they were.</p>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            @if (($store->revenue_model ?? \App\Enums\RevenueModel::SubscriptionCommission)->needsSubscription())
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Assign subscription</h5></div>
                <div class="card-body">
                    @if ($running)
                        <p class="mb-3">On <strong>{{ $running->plan_name }}</strong> until {{ IstDate::date($running->ends_at) }}. A new plan starts after it.</p>
                    @endif
                    <form wire:submit="assign" novalidate data-assign>
                        <label class="form-label" for="planId">Plan <span class="text-danger">*</span></label>
                        <select id="planId" class="form-select @error('planId') is-invalid @enderror" wire:model="planId">
                            <option value="">Choose a plan…</option>
                            @foreach ($plans as $plan)
                                <option value="{{ $plan->id }}">{{ $plan->name }} · {{ $plan->price()->format() }} / {{ $plan->duration_label }}</option>
                            @endforeach
                        </select>
                        @error('planId') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        <label class="form-label mt-2" for="paymentReference">Manual payment reference</label>
                        <input id="paymentReference" type="text" class="form-control" wire:model="paymentReference" placeholder="UTR / cash receipt no. (blank if free)">
                        <label class="form-label mt-2" for="note">Note</label>
                        <input id="note" type="text" class="form-control" wire:model="note">
                        <button type="submit" class="btn btn-success btn-sm mt-3">Assign subscription</button>
                    </form>
                </div>
            </div>
            @else
                <div class="card" data-no-subscription><div class="card-body">Commission only: this store has no subscription plan, expiry or renewal.</div></div>
            @endif
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Subscription history</h5></div>
                <div class="card-body table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Plan</th><th>Status</th><th>Period</th><th>Payment</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($history as $row)
                                <tr>
                                    <td>{{ $row->plan_name }}</td>
                                    <td>{{ $row->state->label() }}</td>
                                    <td>{{ $row->starts_at ? IstDate::date($row->starts_at).' – '.IstDate::date($row->ends_at) : '—' }}</td>
                                    <td>{{ $row->payment_reference ?? $row->gateway_payment_id ?? '—' }}</td>
                                    <td><a href="{{ route('admin.subscription.show', ['id' => $row->id]) }}" wire:navigate>Open</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="f-light">No subscriptions yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

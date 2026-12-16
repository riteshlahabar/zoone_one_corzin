@php
    use App\Enums\SubscriptionStatus;
    use App\Support\IstDate;
@endphp
<div class="container-fluid">
    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1">{{ $subscription->seller->store_name }}</h4>
                        <p class="f-light mb-0">{{ $subscription->seller->city }} · requested {{ IstDate::dateTime($subscription->created_at) }} IST</p>
                    </div>
                    <span class="badge badge-light-{{ $subscription->state->colour() }} f-14">{{ $subscription->state->label() }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach ([
                            'Plan' => $subscription->plan_name,
                            ...($subscription->coupon_code === null ? [] : [
                                'Plan price' => $subscription->planPrice()->format(),
                                'Plan coupon' => $subscription->coupon_code . ' (−' . $subscription->couponDiscount()->format() . ')',
                            ]),
                            'Amount' => $subscription->price()->format(),
                            'Length' => $subscription->duration_months !== null ? \App\Models\SubscriptionPlan::monthsLabel((int) $subscription->duration_months) : $subscription->duration_days . ' ' . Str::plural('day', $subscription->duration_days),
                            'Payment reference' => $subscription->payment_reference ?: '—',
                            'Starts' => $subscription->starts_at ? IstDate::dateTime($subscription->starts_at) : 'On activation',
                            'Ends' => $subscription->ends_at ? IstDate::dateTime($subscription->ends_at) : '—',
                            'Decided by' => $subscription->decidedBy?->name ?? ($subscription->gateway_payment_id ? 'Razorpay (paid online)' : '—'),
                            'Razorpay order' => $subscription->gateway_order_id ?: '—',
                            'Decided at' => $subscription->decided_at ? IstDate::dateTime($subscription->decided_at) : '—',
                        ] as $label => $value)
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">{{ $label }}</p>
                                <p class="mb-0 f-w-500">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if ($subscription->decision_note)
                        <div class="alert alert-light dark mt-3 mb-0">
                            <p class="mb-1 f-w-600">Note</p>
                            <p class="mb-0">{{ $subscription->decision_note }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">This store's history</h5></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Plan</th><th>Amount</th><th>Status</th><th>Starts</th><th>Ends</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($history as $row)
                                    <tr wire:key="h-{{ $row->id }}" @class(['table-active' => $row->id === $subscription->id])>
                                        <td>{{ $row->plan_name }}</td>
                                        <td>{{ $row->price()->format() }}
                                            @if ($row->coupon_code)<div class="crud-under">{{ $row->coupon_code }} −{{ $row->couponDiscount()->format() }}</div>@endif
                                        </td>
                                        <td><span class="badge badge-light-{{ $row->state->colour() }}">{{ $row->state->label() }}</span></td>
                                        <td>{{ $row->starts_at ? IstDate::date($row->starts_at) : '—' }}</td>
                                        <td>{{ $row->ends_at ? IstDate::date($row->ends_at) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0"><h5 class="mb-0">Decision</h5></div>
                <div class="card-body">
                    @if ($running)
                        <p class="f-light mb-3">
                            Currently on <strong>{{ $running->plan_name }}</strong> until {{ IstDate::date($running->ends_at) }}.
                            Activating queues this plan to start after it.
                        </p>
                    @endif

                    @if ($subscription->status === SubscriptionStatus::Pending)
                        @if (! $rejecting)
                            <p class="mb-3">Check that {{ $subscription->price()->format() }} arrived under the reference above, then decide.</p>
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-success" wire:click="activate" wire:loading.attr="disabled">
                                    <i class="fa-solid fa-check me-1"></i> Payment received — activate
                                </button>
                                <button type="button" class="btn btn-outline-danger" wire:click="askReject">
                                    <i class="fa-solid fa-xmark me-1"></i> Reject
                                </button>
                            </div>
                        @else
                            <form wire:submit="reject" novalidate>
                                <label class="form-label" for="note">Reason <span class="text-danger">*</span></label>
                                <textarea id="note" rows="4" class="form-control @error('note') is-invalid @enderror"
                                    wire:model="note" placeholder="No payment found under this reference."></textarea>
                                @error('note')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="d-flex gap-2 mt-3">
                                    <button type="submit" class="btn btn-danger">Reject request</button>
                                    <button type="button" class="btn btn-light" wire:click="cancelReject">Cancel</button>
                                </div>
                            </form>
                        @endif
                    @elseif ($subscription->status === SubscriptionStatus::Active)
                        {{-- Requirements 6.7–6.8: extend with a manual payment record, or cancel. --}}
                        <p class="mb-2">Ends {{ IstDate::date($subscription->ends_at) }}
                            · automatic renewal {{ $subscription->auto_renew ? 'on' : 'off' }}</p>
                        <form wire:submit="extend" novalidate class="mb-3" data-extend>
                            <div class="row g-2">
                                <div class="col-5">
                                    <label class="form-label f-12" for="extendMonths">Extend by (months)</label>
                                    <input id="extendMonths" type="number" min="1" max="120" class="form-control @error('extendMonths') is-invalid @enderror" wire:model="extendMonths">
                                </div>
                                <div class="col-7">
                                    <label class="form-label f-12" for="extendReference">Payment reference</label>
                                    <input id="extendReference" type="text" class="form-control @error('extendReference') is-invalid @enderror" wire:model="extendReference" placeholder="UTR / receipt (optional)">
                                </div>
                            </div>
                            @error('extendMonths') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            @error('extendReference') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            <button type="submit" class="btn btn-primary btn-sm mt-2">Extend subscription</button>
                        </form>
                        <form wire:submit="cancelSubscription" novalidate data-cancel>
                            <label class="form-label f-12" for="cancelReason">Cancel — reason <span class="text-danger">*</span></label>
                            <textarea id="cancelReason" rows="2" class="form-control @error('cancelReason') is-invalid @enderror" wire:model="cancelReason"></textarea>
                            @error('cancelReason') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                            <button type="submit" class="btn btn-outline-danger btn-sm mt-2">Cancel subscription</button>
                        </form>
                    @else
                        <p class="mb-0 f-light">This request has been decided. Nothing more to do here.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

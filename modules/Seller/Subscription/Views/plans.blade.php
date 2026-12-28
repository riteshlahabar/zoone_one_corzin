@php
    use App\Support\IstDate;
@endphp
<div class="container-fluid zo-subs">
    {{-- Where the store stands today --}}
    <div class="row g-3">
        <div class="col-12">
            <div class="card panel-hero zo-subs-hero {{ $running ? 'is-on' : 'is-off' }}">
                <div class="card-body d-flex flex-wrap align-items-center gap-4">
                    <div class="panel-hero-icon">
                        <i class="fa-solid {{ $running ? 'fa-crown' : 'fa-lock' }}" aria-hidden="true"></i>
                    </div>
                    <div class="flex-grow-1">
                        @if ($running)
                            <p class="mb-1 f-light text-uppercase f-12 f-w-600">Current plan</p>
                            <h3 class="mb-1">{{ $running->plan_name }}</h3>
                            <p class="mb-0">
                                Runs until <strong>{{ IstDate::dateTime($running->ends_at) }}</strong> IST
                                · {{ $running->daysLeft() }} {{ Str::plural('day', $running->daysLeft()) }} left
                            </p>
                            @if ($publishNext)
                                {{-- The same popup that opens by itself when the plan starts. --}}
                                <button type="button" class="btn bg-white text-primary f-w-600 mt-3" data-publish-next x-data="{ sent: false }" x-show="! sent"
                                    x-on:store-publish-sent.window="sent = true" x-on:click="$dispatch('publish-store-open')">Publish your store</button>
                            @endif
                            {{-- Requirements 6.9–6.12: automatic renewal, with consent. --}}
                            <div class="zo-subs-pending mt-2" data-auto-renew>
                                @if ($running->auto_renew)
                                    <p class="mb-1 f-w-600"><i class="fa-solid fa-rotate"></i> Automatic renewal is on</p>
                                    <p class="mb-2 f-12">Renews for {{ $running->duration_months ?? 1 }} month(s) when this period ends. Consent given {{ IstDate::dateTime($running->auto_renew_consented_at) }}.</p>
                                    <button type="button" class="btn btn-outline-danger btn-sm" wire:click="turnOffAutoRenew" wire:loading.attr="disabled">Turn off automatic renewal</button>
                                @elseif ($online)
                                    <p class="mb-1 f-w-600">Automatic renewal is off</p>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="autoRenewConsent" wire:model="autoRenewConsent">
                                        <label class="form-check-label f-12" for="autoRenewConsent">I agree that ZooneOne may charge the plan price through Razorpay each time this plan renews, until I turn renewal off.</label>
                                    </div>
                                    @error('autoRenewConsent') <p class="text-danger f-12 mb-2">{{ $message }}</p> @enderror
                                    <button type="button" class="btn btn-primary btn-sm" wire:click="turnOnAutoRenew" wire:loading.attr="disabled">Turn on automatic renewal</button>
                                @else
                                    <p class="mb-0 f-12">Renew manually before it ends. Automatic renewal needs online payment.</p>
                                @endif
                            </div>
                        @elseif ($commissionOnly)
                            <p class="mb-1 f-light text-uppercase f-12 f-w-600">Subscription</p>
                            <h3 class="mb-1" data-commission-only>No subscription for this store</h3>
                            <p class="mb-0">ZooneOne set this store to Commission only: you pay commission on completed sales, and no plan is needed.</p>
                        @elseif ($mayPublish)
                            <p class="mb-1 f-light text-uppercase f-12 f-w-600">Subscription</p>
                            <h3 class="mb-1">No plan needed yet</h3>
                            <p class="mb-0">ZooneOne has not opened subscription plans yet, so your {{ $words->nouns() }} publish as they are saved.</p>
                        @else
                            <p class="mb-1 f-light text-uppercase f-12 f-w-600">No active plan</p>
                            <h3 class="mb-1">Your store is hidden from customers</h3>
                            <p class="mb-0">Without an active plan your store and its {{ $words->nouns() }} are not shown on ZOONE ONE and cannot take {{ $words->orders }}. Choose a plan, then publish your store.</p>
                        @endif
                    </div>
                    @if ($pending)
                        <div class="zo-subs-pending">
                            <span class="badge badge-light-warning f-12 mb-1">{{ $pending->payment_reference ? 'Awaiting payment check' : 'Payment not completed' }}</span>
                            <p class="mb-0 f-w-600">{{ $pending->plan_name }} · {{ $pending->price()->format() }}</p>
                            @if ($pending->coupon_code)
                                <p class="mb-0 f-12">Coupon {{ $pending->coupon_code }} took {{ $pending->couponDiscount()->format() }} off {{ $pending->planPrice()->format() }}</p>
                            @endif
                            @if ($pending->payment_reference)
                                <p class="mb-0 f-light f-12">Ref {{ $pending->payment_reference }} · sent {{ IstDate::dateTime($pending->created_at) }}</p>
                            @else
                                <div class="d-flex gap-2 mt-2">
                                    @if ($online)
                                        <button type="button" class="btn btn-primary btn-sm" wire:click="resumePayment" wire:loading.attr="disabled">Pay now</button>
                                    @endif
                                    <button type="button" class="btn btn-light btn-sm" wire:click="cancelRequest" wire:loading.attr="disabled">Cancel request</button>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- The plans on offer --}}
    <div class="d-flex align-items-end justify-content-between mt-2 mb-3">
        <div>
            <h4 class="mb-0">Plans</h4>
            <p class="f-light mb-0">Paying early is safe: a new plan starts when your current one ends.</p>
        </div>
    </div>

    <div class="row g-3">
        @forelse ($plans as $plan)
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="card h-100 zo-plan {{ $selectedPlan?->id === $plan->id ? 'is-selected' : '' }}">
                    <div class="card-body d-flex flex-column">
                        <h5 class="mb-1">{{ $plan->name }}</h5>
                        <p class="f-light mb-3">{{ $plan->duration_label }}</p>
                        <div class="zo-plan-price mb-3">
                            {{ $plan->isFree() ? 'Free' : $plan->price()->format() }}
                        </div>
                        @if ($plan->description)
                            <p class="mb-3 zo-plan-desc">{{ $plan->description }}</p>
                        @endif
                        <button type="button" class="btn btn-primary mt-auto w-100"
                            wire:click="choose({{ $plan->id }})" @disabled($pending !== null)>
                            {{ $running ? 'Renew with this plan' : 'Choose plan' }}
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card"><div class="card-body panel-empty">No plans are on offer right now.</div></div>
            </div>
        @endforelse
    </div>

    {{-- Confirm the chosen plan --}}
    @if ($selectedPlan)
        <div class="row">
            <div class="col-lg-8">
                <div class="card zo-plan-confirm">
                    <div class="card-header pb-0">
                        <h5 class="mb-0">Subscribe to {{ $selectedPlan->name }}</h5>
                    </div>
                    <form class="card-body" wire:submit="subscribe" novalidate>
                        @unless ($selectedPlan->isFree())
                            @include('seller-subscription::coupon-box')
                        @endunless
                        @if ($selectedPlan->isFree())
                            <p class="mb-3">This plan is free and starts as soon as you confirm. It can be taken once per store.</p>
                        @elseif ($due->isZero())
                            <p class="mb-3">The coupon covers the whole price, so there is nothing to pay. Your plan starts as soon as you confirm.</p>
                        @elseif ($online)
                            <p class="mb-3">
                                Pay <strong>{{ $due->format() }}</strong> securely with Razorpay — UPI, cards,
                                net banking or wallets. Your plan starts the moment the payment succeeds.
                            </p>
                        @else
                            <p class="mb-3">
                                Pay <strong>{{ $due->format() }}</strong> to ZooneOne by UPI or bank transfer,
                                then enter the transaction reference below. Your plan starts once ZooneOne confirms the payment.
                            </p>
                            <div data-crud-field="paymentReference">
                            <label class="form-label" for="paymentReference">
                                Transaction reference (UTR) <span class="text-danger">*</span>
                            </label>
                            <input id="paymentReference" type="text" maxlength="100" autocomplete="off"
                                class="form-control @error('paymentReference') is-invalid @enderror"
                                wire:model="paymentReference" placeholder="e.g. 412345678901">
                            </div>
                        @endif
                        @error('paymentReference')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        <div class="d-flex gap-2 mt-3">
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                {{ $selectedPlan->isFree() ? 'Start free plan' : ($due->isZero() ? 'Start plan' : ($online ? 'Pay ' . $due->format() . ' now' : 'Send for confirmation')) }}
                            </button>
                            <button type="button" class="btn btn-light" wire:click="cancelChoice">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- History --}}
    <div class="card mt-3">
        <div class="card-header pb-0"><h5 class="mb-0">History</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Plan</th><th>Amount</th><th>Status</th><th>Starts</th><th>Ends</th><th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($history as $row)
                            <tr wire:key="sub-{{ $row->id }}">
                                <td class="f-w-600">{{ $row->plan_name }}</td>
                                <td>{{ $row->price()->format() }}
                                    @if ($row->coupon_code)
                                        <div class="crud-under">{{ $row->planPrice()->format() }} − {{ $row->couponDiscount()->format() }} ({{ $row->coupon_code }})</div>
                                    @endif
                                </td>
                                <td><span class="badge badge-light-{{ $row->state->colour() }}">{{ $row->state->label() }}</span></td>
                                <td>{{ $row->starts_at ? IstDate::date($row->starts_at) : '—' }}</td>
                                <td>{{ $row->ends_at ? IstDate::date($row->ends_at) : '—' }}</td>
                                <td class="f-light">{{ $row->decision_note ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center f-light">No subscriptions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    @livewire('seller.subscription.publish-popup', ['storeId' => $storeId], key('publish-popup'))

    @if ($online)
        {{-- Razorpay Checkout. Loaded only when online payment is switched on.
             The success handler posts the three ids back; the server verifies the
             signature before anything changes. --}}
        @script
            <script>
                @include('payment.zo-pay-js')
                const zoOpen = (options) => window.zoPay(
                    options,
                    (r) => $wire.confirmRazorpay(r.razorpay_order_id, r.razorpay_payment_id, r.razorpay_signature),
                    () => $wire.$refresh(),
                );

                $wire.on('zo-razorpay-open', (event) => zoOpen(event.options));
            </script>
        @endscript
    @endif
    <style>
        .zo-subs-hero h3,.zo-subs-hero p,.zo-subs-hero .f-light{color:#fff!important}
        .zo-subs-pending{background:rgba(255,255,255,.95);border-radius:12px;padding:12px 16px}
        /* Both classes, so these beat the banner's white .f-light; the box stays white in dark mode too. */
        .zo-subs-hero .zo-subs-pending :is(p,label){color:#2c323f!important}
        .zo-subs-hero .zo-subs-pending p.text-danger{color:#c62a1f!important}
        .zo-subs-hero .zo-subs-pending .badge{color:#8a5200!important}
        .zo-subs-hero .zo-subs-pending .btn-light{color:#3d3a66!important}
        .zo-subs-pending .form-check-input{border:1px solid #6b6f80}
        .zo-plan{border:1px solid rgba(115,102,255,.15);transition:transform .15s ease,box-shadow .15s ease}
        .zo-plan:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(115,102,255,.15)}
        .zo-plan.is-selected{border:2px solid var(--theme-default)}
        .zo-plan-price{font-size:28px;font-weight:700;color:var(--theme-default)}
        .zo-plan-desc{white-space:pre-line}
    </style>
</div>

@php
    use App\Support\IstDate;
@endphp
<div class="container-fluid zo-subs">
    {{-- Where the store stands today --}}
    <div class="row g-3">
        <div class="col-12">
            <div class="card zo-subs-hero {{ $running ? 'is-on' : 'is-off' }}">
                <div class="card-body d-flex flex-wrap align-items-center gap-4">
                    <div class="zo-subs-hero-icon">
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
                        @elseif ($mayPublish)
                            <p class="mb-1 f-light text-uppercase f-12 f-w-600">Subscription</p>
                            <h3 class="mb-1">No plan needed yet</h3>
                            <p class="mb-0">ZooneOne has not opened subscription plans yet, so your products publish as they are saved.</p>
                        @else
                            <p class="mb-1 f-light text-uppercase f-12 f-w-600">No active plan</p>
                            <h3 class="mb-1">Choose a plan to publish your products</h3>
                            <p class="mb-0">Products you add are kept as drafts. Once a plan is active they can go live on the storefront.</p>
                        @endif
                    </div>
                    @if ($pending)
                        <div class="zo-subs-pending">
                            <span class="badge badge-light-warning f-12 mb-1">Awaiting payment check</span>
                            <p class="mb-0 f-w-600">{{ $pending->plan_name }} · {{ $pending->price()->format() }}</p>
                            <p class="mb-0 f-light f-12">Ref {{ $pending->payment_reference }} · sent {{ IstDate::dateTime($pending->created_at) }}</p>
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
                <div class="card"><div class="card-body text-center f-light">No plans are on offer right now.</div></div>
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
                        @if ($selectedPlan->isFree())
                            <p class="mb-3">This plan is free and starts as soon as you confirm. It can be taken once per store.</p>
                        @else
                            <p class="mb-3">
                                Pay <strong>{{ $selectedPlan->price()->format() }}</strong> to ZooneOne by UPI or bank transfer,
                                then enter the transaction reference below. Your plan starts once ZooneOne confirms the payment.
                            </p>
                            <label class="form-label" for="paymentReference">
                                Transaction reference (UTR) <span class="text-danger">*</span>
                            </label>
                            <input id="paymentReference" type="text" maxlength="100" autocomplete="off"
                                class="form-control @error('paymentReference') is-invalid @enderror"
                                wire:model="paymentReference" placeholder="e.g. 412345678901">
                        @endif
                        @error('paymentReference')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        <div class="d-flex gap-2 mt-3">
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
                                {{ $selectedPlan->isFree() ? 'Start free plan' : 'Send for confirmation' }}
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
                                <td>{{ $row->price()->format() }}</td>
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

    <style>
        .zo-subs-hero{border:0;color:#fff;overflow:hidden}
        .zo-subs-hero.is-on{background:linear-gradient(120deg,#7366ff 0%,#40b8f5 100%)}
        .zo-subs-hero.is-off{background:linear-gradient(120deg,#2c323f 0%,#7366ff 100%)}
        .zo-subs-hero h3,.zo-subs-hero p,.zo-subs-hero .f-light{color:#fff!important}
        .zo-subs-hero-icon{width:64px;height:64px;border-radius:18px;display:grid;place-items:center;font-size:26px;background:rgba(255,255,255,.18)}
        .zo-subs-pending{background:rgba(255,255,255,.95);border-radius:12px;padding:12px 16px}
        .zo-subs-pending p{color:#2c323f!important}
        .zo-plan{border:1px solid rgba(115,102,255,.15);transition:transform .15s ease,box-shadow .15s ease}
        .zo-plan:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(115,102,255,.15)}
        .zo-plan.is-selected{border:2px solid #7366ff}
        .zo-plan-price{font-size:28px;font-weight:700;color:#7366ff}
        .zo-plan-desc{white-space:pre-line}
    </style>
</div>

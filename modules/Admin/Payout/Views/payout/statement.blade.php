@php
    use App\Support\IstDate;
@endphp
<div>
    {{-- Marking a transfer paid happens over a Livewire update, and the layout's
         banner is only rendered on a full page load — so the outcome is
         reported inside the component. --}}
    <div class="container-fluid">
        @include('cuba.layouts.flash')

        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div
                        class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <h4 class="mb-1">Settlement #{{ $payout->id }}</h4>
                            <p class="f-light mb-0">
                                <a href="{{ route('admin.seller.review', ['id' => $payout->seller_id]) }}"
                                    wire:navigate>{{ $payout->seller->store_name }}</a>
                                · {{ IstDate::date($payout->period_start) }}
                                to {{ IstDate::date($payout->period_end) }}
                                · {{ $payout->contentsLabel() }}
                            </p>
                        </div>
                        <span class="badge badge-light-{{ $payout->status->colour() }} f-14">
                            {{ $payout->status->label() }}
                        </span>
                    </div>

                    <div class="card-body">
                        <div class="statgrid">
                            <x-panel.stat-card label="Gross sales" :value="$payout->gross()->format()" icon="fa-cart-shopping" tone="info" />
                            <x-panel.stat-card label="ZooneOne commission" :value="$payout->commission()->format()" icon="fa-percent" tone="danger" />
                            <x-panel.stat-card label="Paid to the store" :value="$payout->net()->format()" icon="fa-money-bill-transfer" tone="success" />
                        </div>

                        @if ($payout->reduction()->toPaise() > 0)
                            <p class="mb-0 mt-3">
                                These sales earned the store {{ $payout->share()->format() }}.
                                {{ $payout->reduction()->format() }} of it was already withdrawn, waiting to be
                                paid, or used for commission the store owed, so this settlement pays {{ $payout->net()->format() }}.
                            </p>
                        @endif

                        <p class="f-light f-12 mb-0 mt-3">
                            Every sale figure is the one saved when each order was placed, so this
                            statement cannot disagree with what the store was shown at the
                            time or with the commission actually charged. The store keeps
                            the delivery fee, because the store delivered.
                        </p>
                    </div>
                </div>
            </div>

            {{-- The one decision left on this settlement --}}
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header pb-0">
                        <h5 class="mb-0">The transfer</h5>
                    </div>
                    <div class="card-body">
                        @if ($payout->isPaid())
                            <p class="mb-1 f-w-500">{{ $payout->net()->format() }} was sent.</p>
                            <p class="f-light f-12 mb-0">
                                Reference <span class="f-w-600">{{ $payout->reference }}</span><br>
                                {{ $payout->paidBy?->name ?? 'Unknown operator' }} ·
                                {{ IstDate::dateTime($payout->paid_at) }}
                            </p>
                        @elseif (! $this->mayMarkPaid($payout))
                            <p class="mb-0 f-light">
                                This settlement is in a state that cannot be marked paid.
                            </p>
                        @elseif ($transferBlocked !== null)
                            <p class="mb-0 text-danger">{{ $transferBlocked }}</p>
                        @elseif ($confirming)
                            <p class="f-light f-12">
                                Confirm only once the money has actually left the bank.
                                This cannot be undone.
                            </p>
                            <div data-crud-field="reference">
                                <label class="form-label" for="field-reference">
                                    Bank reference
                                    <span class="text-danger" aria-hidden="true">*</span>
                                    <span class="visually-hidden">required</span>
                                </label>
                                <input id="field-reference" type="text"
                                    class="form-control @error('reference') is-invalid @enderror"
                                    placeholder="NEFT/UTR number" wire:model="reference">
                                @error('reference')
                                    <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="d-flex gap-2 mt-3">
                                <button type="button" class="btn btn-success btn-sm" wire:click="markPaid"
                                    wire:loading.attr="disabled">
                                    Mark {{ $payout->net()->format() }} paid
                                </button>
                                <button type="button" class="btn btn-light btn-sm"
                                    wire:click="closeTransfer">Cancel</button>
                            </div>
                        @else
                            <p class="mb-3 f-light">
                                {{ $payout->net()->format() }} is owed to
                                {{ $payout->seller->store_name }} and has not been marked sent.
                            </p>
                            <button type="button" class="btn btn-success btn-sm" wire:click="openTransfer">
                                <i data-feather="check-circle" class="me-1"></i> Confirm the transfer
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- The lines themselves, with the kit's pagination and its CSV / XLSX / XLS
         export — the file a store is sent when it asks what it was paid for. --}}
    @include('crud.table-page', ['config' => $config, 'rows' => $rows])
</div>

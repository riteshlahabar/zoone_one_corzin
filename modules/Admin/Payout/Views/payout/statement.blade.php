@php
    use App\Support\IstDate;
@endphp
<div>
    {{-- Marking a transfer paid happens over a Livewire update, and the layout's
         banner is only rendered on a full page load — so the outcome is
         reported inside the component. A full page load already shows it in
         the layout, so it is not repeated there. --}}
    <div class="container-fluid">
        @if (request()->hasHeader('X-Livewire'))
            @include('cuba.layouts.flash')
        @endif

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
                                · {{ $payout->orders_count }}
                                {{ Str::plural('order', $payout->orders_count) }}
                            </p>
                        </div>
                        <span class="badge badge-light-{{ $payout->status->colour() }} f-14">
                            {{ $payout->status->label() }}
                        </span>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">
                            @foreach ([
        ['label' => 'Gross sales', 'value' => $payout->gross()->format()],
        ['label' => 'ZooneOne commission', 'value' => $payout->commission()->format()],
        ['label' => 'Paid to the store', 'value' => $payout->net()->format()],
    ] as $figure)
                                <div class="col-md-4">
                                    <p class="f-light f-12 mb-1">{{ $figure['label'] }}</p>
                                    <h5 class="mb-0">{{ $figure['value'] }}</h5>
                                </div>
                            @endforeach
                        </div>

                        <p class="f-light f-12 mb-0 mt-3">
                            Every figure is copied from the orders' own snapshots, so this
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

                <a href="{{ route('admin.payout.index') }}" class="btn btn-link p-0" wire:navigate>
                    ← Back to settlements
                </a>
            </div>
        </div>
    </div>

    {{-- The lines themselves, with the kit's pagination and its CSV / XLSX / XLS
         export — the file a store is sent when it asks what it was paid for. --}}
    @include('crud.table-page', ['config' => $config, 'rows' => $rows])
</div>

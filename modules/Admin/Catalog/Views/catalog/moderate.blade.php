@php
    use App\Enums\ItemStatus;
    use App\Support\IstDate;
@endphp
<div class="container-fluid">
    <div class="row">
        {{-- The item --}}
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h4 class="mb-1">{{ $item->name }}</h4>
                        <p class="f-light mb-0">
                            {{ $item->seller->store_name }} ·
                            {{ $item->seller->superCategory->name }} ·
                            added {{ IstDate::date($item->created_at) }}
                        </p>
                    </div>
                    <span class="badge badge-light-{{ $item->status->colour() }} f-14">
                        {{ $item->status->label() }}
                    </span>
                </div>

                <div class="card-body">
                    <div class="row g-3">
                        @foreach ([
        'Price' => $item->price()->format(),
        'Selling unit' => $item->unit_label,
        'Category' => $item->category->name,
        'SKU' => $item->sku ?: '—',
        'Slug' => $item->slug,
        'Last updated' => IstDate::dateTime($item->updated_at),
    ] as $label => $value)
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">{{ $label }}</p>
                                <p class="mb-0 f-w-500">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>

                    <hr>

                    <p class="f-light f-12 mb-1">Description</p>
                    <p class="mb-0">{{ $item->description ?: 'The seller has not written one.' }}</p>

                    @if ($item->status_reason)
                        <div class="alert alert-light dark mt-3 mb-0">
                            <p class="mb-1 f-w-600">Last decision</p>
                            <p class="mb-0">
                                {{ $item->status_reason }}
                                <span class="f-light d-block f-12">
                                    {{ $item->statusChangedBy?->name }} ·
                                    {{ IstDate::dateTime($item->status_changed_at) }}
                                </span>
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Availability is three separate conditions, so it is shown as three. --}}
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Availability</h5>
                    <p class="f-light mb-0">An item sells only when all three hold.</p>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <p class="f-light f-12 mb-1">Moderation</p>
                            <span class="badge badge-light-{{ $item->status->canSell() ? 'success' : 'danger' }}">
                                {{ $item->status->canSell() ? 'Published' : $item->status->label() }}
                            </span>
                        </div>
                        <div class="col-md-4">
                            <p class="f-light f-12 mb-1">Seller stock flag</p>
                            <span class="badge badge-light-{{ $item->is_in_stock ? 'success' : 'warning' }}">
                                {{ $item->is_in_stock ? 'In stock' : 'Out of stock' }}
                            </span>
                        </div>
                        <div class="col-md-4">
                            <p class="f-light f-12 mb-1">Admin withdrawal</p>
                            <span class="badge badge-light-{{ $item->is_stock_blocked ? 'danger' : 'success' }}">
                                {{ $item->is_stock_blocked ? 'Withdrawn' : 'Not withdrawn' }}
                            </span>
                        </div>
                    </div>

                    <div class="alert alert-light dark mt-3 mb-0">
                        <p class="mb-0">
                            @if ($item->isSellable())
                                On sale now.
                            @else
                                Not on sale — {{ $item->unavailableReason() }}.
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Decisions --}}
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header pb-0">
                    <h5 class="mb-0">Decision</h5>
                    <p class="f-light mb-0">
                        Allowed from {{ $item->status->label() }}:
                        @forelse ($item->status->allowedTransitions() as $target)
                            <span class="badge badge-light-{{ $target->colour() }}">{{ $target->label() }}</span>
                        @empty
                            nothing
                        @endforelse
                    </p>
                </div>

                <div class="card-body">
                    @if ($askingReason)
                        <div data-crud-field="reason">
                            <label class="form-label" for="reject-reason">
                                Reason <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <textarea id="reject-reason" rows="4"
                                class="form-control @error('reason') is-invalid @enderror" wire:model="reason"
                                placeholder="The seller is shown exactly this text."></textarea>
                            @error('reason')
                                <div class="d-block invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex gap-2 mt-3">
                            <button type="button" class="btn btn-danger" wire:click="reject">Confirm rejection</button>
                            <button type="button" class="btn btn-light" wire:click="cancelReason">Cancel</button>
                        </div>
                    @else
                        <div class="d-grid gap-2">
                            @if (in_array(ItemStatus::Published, $item->status->allowedTransitions(), true))
                                <button type="button" class="btn btn-success" wire:click="publish">
                                    Publish this item
                                </button>
                            @endif

                            @if (in_array(ItemStatus::Rejected, $item->status->allowedTransitions(), true))
                                <button type="button" class="btn btn-outline-danger" wire:click="askForReason">
                                    Reject with a reason
                                </button>
                            @endif

                            <button type="button"
                                class="btn btn-outline-{{ $item->is_stock_blocked ? 'success' : 'secondary' }}"
                                wire:click="toggleWithdrawn">
                                {{ $item->is_stock_blocked ? 'Return to sale' : 'Withdraw from sale' }}
                            </button>
                        </div>

                        <p class="f-light f-12 mb-0 mt-3">
                            Withdrawing does not change the status. The seller cannot undo it.
                        </p>
                    @endif
                </div>

                <div class="card-footer">
                    <a href="{{ route('admin.item.index') }}" class="btn btn-link p-0" wire:navigate>
                        ← Back to catalog
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

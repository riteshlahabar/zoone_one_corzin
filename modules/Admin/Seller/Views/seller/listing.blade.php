{{-- Admin → Vendor Details → Vendor Listings → one listing. Read-only. --}}
@php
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
                            {{ $item->seller->category?->name ?? '' }} ·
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
        'Subcategory' => $item->category->name,
        'SKU' => $item->sku ?: '—',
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
                            <p class="mb-1 f-w-600">Last status note</p>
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
                    <p class="f-light mb-0">A listing sells only when all three hold.</p>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <p class="f-light f-12 mb-1">Status</p>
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
                            <p class="f-light f-12 mb-1">Withdrawn earlier by ZooneOne</p>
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

        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <p class="f-light mb-3">Read-only. Listings are managed by the seller in the Seller Panel.</p>
                    <a href="{{ route('admin.seller.listings', ['id' => $item->seller_id]) }}" class="btn btn-light w-100" wire:navigate>
                        Back to {{ $item->seller->store_name }}'s listings
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

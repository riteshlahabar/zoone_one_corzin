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
                        @php($tag = \App\Support\PriceTag::for($item))
                        @foreach (array_filter([
        'Business type' => $item->businessType()?->label(),
        'Selling price' => $tag->text(),
        'Original price' => $tag->original?->format(),
        'Discount' => $tag->percentOff ? $tag->percentOff.'% off' : null,
        'Selling unit' => $item->unit_label ?: null,
        'Subcategory' => $item->category->name,
        'SKU' => $item->sku,
        'Food type' => $item->foodType()->hasMark() ? $item->foodType()->label() : null,
        'Preparation time' => $item->prep_minutes ? $item->prep_minutes.' min' : null,
        'Stock' => $item->stock_qty === null || $item->isVariable() ? null : (string) $item->stock_qty,
        'Last updated' => IstDate::dateTime($item->updated_at),
    ], fn ($value) => $value !== null && $value !== '') as $label => $value)
                            <div class="col-md-4">
                                <p class="f-light f-12 mb-1">{{ $label }}</p>
                                <p class="mb-0 f-w-500">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>

                    <hr>

                    <p class="f-light f-12 mb-1">Description</p>
                    <p class="mb-0">{{ $item->description ?: 'The seller has not written one.' }}</p>

                    {{-- Point 23: the subcategory's dynamic attributes as the seller filled them. --}}
                    @php($specs = $item->specificationRows())
                    @if ($specs !== [])
                        <hr>
                        <p class="f-light f-12 mb-2">Specifications</p>
                        <div class="row g-2">
                            @foreach ($specs as $spec)
                                <div class="col-md-4"><span class="f-light">{{ $spec['label'] }}:</span> <span class="f-w-500">{{ $spec['value'] }}</span></div>
                            @endforeach
                        </div>
                    @endif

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

            {{-- Point 23: variations, portions or packages, each with its own figures. --}}
            @php($children = $item->variants()->with('attributeValues.option')->get())
            @if ($children->isNotEmpty())
                @php($food = $item->businessType() === \App\Enums\BusinessType::Food)
                <div class="card">
                    <div class="card-header pb-0">
                        <h5 class="mb-0">{{ $item->kind === \App\Enums\ItemKind::Service ? 'Packages' : ($food ? 'Portions' : 'Variations') }} ({{ $children->count() }})</h5>
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr>
                                <th>Option</th><th class="text-end">Original</th><th class="text-end">Selling</th>
                                @unless ($food)<th>SKU</th><th class="text-end">Stock</th>@endunless
                                <th>{{ $food ? 'Available' : 'In stock' }}</th>
                            </tr></thead>
                            <tbody>
                                @foreach ($children as $child)
                                    <tr>
                                        <td>{{ $child->unit_label ?: $child->name }}</td>
                                        <td class="text-end">{{ $child->originalPrice()?->format() ?? '—' }}</td>
                                        <td class="text-end">{{ $child->price()->format() }}</td>
                                        @unless ($food)<td>{{ $child->sku ?? '—' }}</td><td class="text-end">{{ $child->stock_qty ?? '—' }}</td>@endunless
                                        <td>{{ $child->is_in_stock ? 'Yes' : 'No' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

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
                    <p class="f-light mb-3">Listings are managed by the seller. ZooneOne may only deactivate or reactivate one, with a reason.</p>
                    <div class="mb-3" data-crud-field="reason">
                        <label class="form-label" for="listing-reason">Reason <span class="text-danger">*</span></label>
                        <textarea id="listing-reason" rows="3" class="form-control @error('reason') is-invalid @enderror" wire:model="reason"
                            placeholder="The vendor is shown exactly this text."></textarea>
                        @error('reason')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    @if ($item->is_stock_blocked)
                        <button type="button" class="btn btn-success w-100 mb-2" wire:click="withdraw(false)">Reactivate listing</button>
                    @else
                        <button type="button" class="btn btn-outline-danger w-100 mb-2" wire:click="withdraw(true)">Deactivate listing</button>
                    @endif
                    <a href="{{ route('admin.seller.listings', ['id' => $item->seller_id]) }}" class="btn btn-light w-100" wire:navigate>
                        Back to {{ $item->seller->store_name }}'s listings
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

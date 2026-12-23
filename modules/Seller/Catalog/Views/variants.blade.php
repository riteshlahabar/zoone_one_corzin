{{-- Variations of one product (ItemVariants). A Variable product sells only
     through these; a Simple product's older sizes or packs follow its main row. --}}
@php($variable = $product->isVariable())
<div class="card" id="item-variants">
    <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h5 class="mb-1">{{ $variable ? 'Variations' : 'Older sizes or packs' }}</h5>
            <p class="f-light mb-0">
                @if ($variable)
                    Each variation is one combination of {{ $axes->pluck('name')->implode(', ') ?: 'options' }},
                    with its own {{ $food ? 'price' : 'price, stock, SKU' }} and optional photos.
                @else
                    Added before variable {{ $food ? 'dishes' : 'products' }} existed. Each has its own price{{ $food ? '' : ' and stock' }}.
                @endif
            </p>
        </div>
        @unless ($showForm)
            <button type="button" class="btn btn-primary btn-sm" wire:click="add" @disabled($variable && $axes->isEmpty())>
                <i class="fa-solid fa-plus me-1"></i> Add {{ $variable ? 'variation' : 'variant' }}
            </button>
        @endunless
    </div>

    <div class="card-body">
        @if ($flash)
            <div class="alert alert-light-{{ $flash['type'] }} py-2">{{ $flash['text'] }}</div>
        @endif

        @if ($approved)
            <p class="f-light f-12">Customers already see this {{ $words->product }}. A new variation, or a change to the options{{ $food ? '' : ', SKU' }} or photos of one, goes to ZooneOne for approval.
                {{ $food ? 'Price, availability' : 'Price, stock' }} and removing a variation change at once.</p>
        @endif

        @if ($variable && $axes->isEmpty())
            <div class="alert alert-light-warning py-2">This subcategory has no variation options yet. Please contact ZooneOne.</div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        @if ($variable)<th>Photos</th>@endif
                        <th>{{ $variable ? 'Variation' : 'Option' }}</th>
                        <th class="text-end">Original</th>
                        <th class="text-end">Price</th>
                        @unless ($food)
                            <th>SKU</th>
                            <th class="text-end">Qty</th>
                        @endunless
                        <th class="text-center">{{ $food ? 'Available' : 'In stock' }}</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @unless ($variable)
                        <tr class="table-active">
                            <td>{{ $product->unit_label }} <span class="badge badge-light-primary ms-1">Main</span></td>
                            <td class="text-end">{{ $product->originalPrice()?->format() ?? '—' }}</td>
                            <td class="text-end">{{ $product->price()->format() }}</td>
                            @unless ($food)
                                <td>{{ $product->sku ?? '—' }}</td>
                                <td class="text-end">{{ $product->stock_qty ?? '—' }}</td>
                            @endunless
                            <td class="text-center">
                                <span class="badge badge-light-{{ $product->is_in_stock ? 'success' : 'warning' }}">
                                    {{ $product->is_in_stock ? 'Yes' : 'No' }}</span>
                            </td>
                            <td class="text-end f-light f-12">Edit above</td>
                        </tr>
                    @endunless
                    @forelse ($variants as $row)
                        <tr wire:key="variant-{{ $row->id }}">
                            @if ($variable)
                                <td>
                                    @if ($url = \App\Support\ItemPhotoUrl::for($row->image_path))
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <x-viewer.thumb :src="$url" :small="\App\Support\ItemPhotoUrl::small($row->image_path)" :title="$row->unit_label" group="variations" width="40" height="40" class="rounded object-fit-cover" />
                                            @if ($row->images->isNotEmpty())<span class="f-light f-12">+{{ $row->images->count() }}</span>@endif
                                        </span>
                                    @else
                                        <span class="f-light f-12">Main photos</span>
                                    @endif
                                </td>
                            @endif
                            <td>
                                {{ $row->unit_label }}
                                @if (in_array((int) $row->id, $changedIds, true))
                                    <span class="badge badge-light-{{ $refused ? 'danger' : 'warning' }} ms-1">{{ $refused ? 'Change rejected' : 'Change waiting' }}</span>
                                @endif
                            </td>
                            <td class="text-end">{{ $row->originalPrice()?->format() ?? '—' }}</td>
                            <td class="text-end">
                                {{ $row->price()->format() }}
                                @if ($row->discountPercent())<span class="badge badge-light-success ms-1">{{ $row->discountPercent() }}% off</span>@endif
                            </td>
                            @unless ($food)
                                <td>{{ $row->sku ?? '—' }}</td>
                                <td class="text-end">{{ $row->stock_qty ?? '—' }}</td>
                            @endunless
                            <td class="text-center">
                                @php($inStock = $row->is_in_stock && ! $row->isSoldOut() && ! $row->is_stock_blocked)
                                <span class="badge badge-light-{{ $inStock ? 'success' : 'warning' }}">
                                    {{ $inStock ? 'Yes' : ($row->isSoldOut() ? 'Sold out' : 'No') }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    wire:click="edit({{ $row->id }})">Edit</button>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    wire:click="delete({{ $row->id }})"
                                    wire:confirm="Remove the {{ $row->unit_label }} variation?">Remove</button>
                            </td>
                        </tr>
                    @empty
                        @if ($variable && $waiting === [])
                            <tr><td colspan="{{ $food ? 6 : 8 }}" class="text-center f-light">No variations yet. Customers can buy this {{ $words->product }} once it has one.</td></tr>
                        @endif
                    @endforelse
                    @foreach ($waiting as $entry)
                        @include('seller-catalog::waiting-variant-row', ['entry' => $entry])
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($variable && ! $food)
            <p class="f-light f-12 mt-2 mb-0">Total stock: {{ $variants->sum('stock_qty') }}.</p>
        @endif

        @if ($showForm)
            <div class="border rounded p-3 mt-3">
                <h6 class="f-w-600 mb-3">{{ $editingId || $editingKey ? 'Edit variation' : 'New variation' }}</h6>
                @error('variant.options')<div class="alert alert-light-danger py-2">{{ $message }}</div>@enderror
                <div class="row g-3">
                    @if ($variable)
                        @foreach ($axes as $attribute)
                            @php($key = 'variant.options.' . $attribute->id)
                            <div class="col-md-3" data-crud-field="{{ $key }}">
                                <label class="form-label" for="variant-option-{{ $attribute->id }}">{{ $attribute->name }} <span class="text-danger">*</span></label>
                                <select id="variant-option-{{ $attribute->id }}" class="form-select @error($key) is-invalid @enderror" wire:model="{{ $key }}">
                                    <option value="">Choose…</option>
                                    @foreach ($attribute->options as $option)
                                        <option value="{{ $option->id }}">{{ $option->value }}</option>
                                    @endforeach
                                </select>
                                @error($key)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    @endif
                    @foreach (array_filter([
                        $variable ? null : ['label', 'Size or pack', 'text', '2 kg', true, 'col-md-3'],
                        ['compare_at_rupees', 'Original price (₹)', 'number', 'Optional', false, 'col-md-3'],
                        ['price_rupees', 'Selling price (₹)', 'number', '0.00', true, 'col-md-3'],
                        $food ? null : ['stock_qty', 'Stock quantity', 'number', '0', true, 'col-md-2'],
                        $food ? null : ['sku', 'SKU', 'text', 'Optional', false, 'col-md-4'],
                    ]) as [$key, $label, $type, $placeholder, $required, $width])
                        <div class="{{ $width }}" data-crud-field="variant-{{ $key }}">
                            <label class="form-label" for="variant-{{ $key }}">
                                {{ $label }} @if ($required)<span class="text-danger">*</span>@endif
                            </label>
                            <input id="variant-{{ $key }}" type="{{ $type }}" placeholder="{{ $placeholder }}"
                                @if ($type === 'number') step="{{ $key === 'stock_qty' ? '1' : '0.01' }}" min="0" @endif
                                class="form-control @error('variant.'.$key) is-invalid @enderror"
                                wire:model="variant.{{ $key }}">
                            @error('variant.'.$key)
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    @endforeach
                    @include('seller-catalog::receive-line', ['model' => 'variant.price_rupees', 'input' => 'variant-price_rupees', 'for' => 'unit'])
                    @if ($variable)
                        <div class="col-12">
                            <label class="form-label" for="variant-field-photos">Variation photos</label>
                            <small class="form-text f-light d-block mt-0 mb-2">Optional. JPG, PNG or WebP. {{ \App\Pictures\PictureStore::HINT }}
                                The first photo is its cover. Without any, the main photos are shown.</small>
                            @include('seller-catalog::photos-field', ['idPrefix' => 'variant-', 'saveWith' => 'variation'])
                        </div>
                    @endif
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="variant-in-stock"
                                wire:model="variant.is_in_stock">
                            <label class="form-check-label" for="variant-in-stock">{{ $food ? 'Available' : 'In stock' }}</label>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <button type="button" class="btn btn-primary" wire:click="save" wire:loading.attr="disabled">
                        Save variation
                    </button>
                    <button type="button" class="btn btn-light" wire:click="cancel">Cancel</button>
                </div>
            </div>
        @endif
    </div>
</div>

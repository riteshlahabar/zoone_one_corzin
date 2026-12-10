{{-- Other sizes or packs of one product. The product row is the first option. --}}
<div class="card" id="item-variants">
    <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
            <h5 class="mb-1">Variants</h5>
            <p class="f-light mb-0">
                Sell this product in more sizes or packs — each with its own price and stock.
                Customers choose the option on the product page.
            </p>
        </div>
        @unless ($showForm)
            <button type="button" class="btn btn-primary btn-sm" wire:click="add">
                <i class="fa-solid fa-plus me-1"></i> Add variant
            </button>
        @endunless
    </div>

    <div class="card-body">
        @if ($flash)
            <div class="alert alert-light-{{ $flash['type'] }} py-2">{{ $flash['text'] }}</div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Option</th>
                        <th class="text-end">Price</th>
                        <th>SKU</th>
                        <th class="text-end">Qty</th>
                        <th class="text-center">In stock</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-active">
                        <td>{{ $product->unit_label }} <span class="badge badge-light-primary ms-1">Main</span></td>
                        <td class="text-end">{{ $product->price()->format() }}</td>
                        <td>{{ $product->sku ?? '—' }}</td>
                        <td class="text-end">{{ $product->stock_qty ?? '—' }}</td>
                        <td class="text-center">
                            <span class="badge badge-light-{{ $product->is_in_stock ? 'success' : 'warning' }}">
                                {{ $product->is_in_stock ? 'Yes' : 'No' }}</span>
                        </td>
                        <td class="text-end f-light f-12">Edit above</td>
                    </tr>
                    @foreach ($variants as $row)
                        <tr wire:key="variant-{{ $row->id }}">
                            <td>{{ $row->unit_label }}</td>
                            <td class="text-end">{{ $row->price()->format() }}</td>
                            <td>{{ $row->sku ?? '—' }}</td>
                            <td class="text-end">{{ $row->stock_qty ?? '—' }}</td>
                            <td class="text-center">
                                <span class="badge badge-light-{{ $row->isSellable() ? 'success' : 'warning' }}">
                                    {{ $row->isSellable() ? 'Yes' : ($row->isSoldOut() ? 'Sold out' : 'No') }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    wire:click="edit({{ $row->id }})">Edit</button>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    wire:click="delete({{ $row->id }})"
                                    wire:confirm="Remove the {{ $row->unit_label }} option?">Remove</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($showForm)
            <div class="border rounded p-3 mt-3">
                <h6 class="f-w-600 mb-3">{{ $editingId ? 'Edit variant' : 'New variant' }}</h6>
                <div class="row g-3">
                    @foreach ([
                        ['label', 'Size or pack', 'text', '2 kg', true, 'col-md-3'],
                        ['price_rupees', 'Price (₹)', 'number', '0.00', true, 'col-md-3'],
                        ['stock_qty', 'Stock quantity', 'number', '0', true, 'col-md-2'],
                        ['sku', 'SKU', 'text', 'Optional', false, 'col-md-4'],
                    ] as [$key, $label, $type, $placeholder, $required, $width])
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
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="variant-in-stock"
                                wire:model="variant.is_in_stock">
                            <label class="form-check-label" for="variant-in-stock">In stock</label>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <button type="button" class="btn btn-primary" wire:click="save" wire:loading.attr="disabled">
                        Save variant
                    </button>
                    <button type="button" class="btn btn-light" wire:click="cancel">Cancel</button>
                </div>
            </div>
        @endif
    </div>
</div>

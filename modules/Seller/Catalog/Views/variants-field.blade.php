{{-- Variants inside the item form. Add: rows saved with the product
     (CollectsNewVariants). Edit: a pointer to the Variants card below. --}}
@if ($this->isEditing())
    @php($count = $this->existingVariantCount())
    <div class="d-flex flex-wrap align-items-center gap-3">
        <span class="badge badge-light-primary f-14">{{ $count }} {{ Str::plural('variant', $count) }}</span>
        <a href="#item-variants" class="btn btn-outline-primary btn-sm">
            <i class="fa-solid fa-layer-group me-1"></i> {{ $count ? 'Manage variants' : 'Add a variant' }}
        </a>
        <span class="f-light f-12">Variants are edited in the Variants card at the bottom of this page.</span>
    </div>
@else
    <div class="table-responsive">
        @if ($newVariants !== [])
            <table class="table align-middle mb-2">
                <thead class="table-light">
                    <tr>
                        <th>Size or pack <span class="text-danger">*</span></th>
                        <th>Price (₹) <span class="text-danger">*</span></th>
                        <th>Stock qty <span class="text-danger">*</span></th>
                        <th>SKU</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($newVariants as $i => $row)
                        <tr wire:key="new-variant-{{ $i }}">
                            @foreach ([['label', 'text', '2 kg'], ['price_rupees', 'number', '0.00'], ['stock_qty', 'number', '0'], ['sku', 'text', 'Optional']] as [$key, $type, $ph])
                                @php($name = "newVariants.{$i}.{$key}")
                                <td data-crud-field="{{ $name }}">
                                    <input type="{{ $type }}" placeholder="{{ $ph }}" aria-label="{{ $key }}"
                                        @if ($type === 'number') min="0" step="{{ $key === 'stock_qty' ? '1' : '0.01' }}" @endif
                                        class="form-control form-control-sm @error($name) is-invalid @enderror"
                                        wire:model="{{ $name }}">
                                    @error($name)
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </td>
                            @endforeach
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    wire:click="removeVariantRow({{ $i }})" aria-label="Remove this variant">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <button type="button" class="btn btn-outline-primary btn-sm" wire:click="addVariantRow">
        <i class="fa-solid fa-plus me-1"></i> Add a size or pack
    </button>
    <small class="form-text f-light d-block mt-1">
        The size, price and stock above are the main option. Add rows here for the others, such as 500 g or 2 kg.
    </small>
@endif

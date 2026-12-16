{{-- A Variable product's variations (CollectsNewVariants). Add: rows saved with
     the product. Edit: a pointer to the Variations card below. --}}
@php($axes = $this->variationAttributes())
{{-- A food portion has no stock count or SKU (decisions #51, #58). --}}
@php($food = $this->foodForm())

@if ($this->isEditing())
    @php($count = $this->existingVariantCount())
    <div class="d-flex flex-wrap align-items-center gap-3">
        <span class="badge badge-light-primary f-14">{{ $count }} {{ Str::plural('variation', $count) }}</span>
        <a href="#item-variants" class="btn btn-outline-primary btn-sm">
            <i class="fa-solid fa-layer-group me-1"></i> {{ $count ? 'Manage variations' : 'Add a variation' }}
        </a>
        <span class="f-light f-12">Variations are edited in the Variations card at the bottom of this page.</span>
    </div>
@elseif (($form['category_id'] ?? '') === '')
    <div class="alert alert-light-secondary mb-0">Choose the subcategory first: its variation options are listed here.</div>
@elseif ($axes->isEmpty())
    <div id="field-variations" class="alert alert-light-warning mb-0">
        This subcategory has no variation options (such as size or colour) yet. Please contact ZooneOne, or make it a simple product.
    </div>
@else
    @error('newVariants')<div class="alert alert-light-danger py-2" data-crud-field="newVariants">{{ $message }}</div>@enderror
    <div class="table-responsive">
        @if ($newVariants !== [])
            <table class="table align-middle mb-2">
                <thead class="table-light">
                    <tr>
                        @foreach ($axes as $attribute)
                            <th>{{ $attribute->name }} <span class="text-danger">*</span></th>
                        @endforeach
                        <th>Original price (₹)</th>
                        <th>Selling price (₹) <span class="text-danger">*</span></th>
                        @unless ($food)
                            <th>Stock <span class="text-danger">*</span></th>
                            <th>SKU</th>
                        @endunless
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($newVariants as $i => $row)
                        <tr wire:key="new-variation-{{ $i }}">
                            @foreach ($axes as $attribute)
                                @php($name = "newVariants.{$i}.options.{$attribute->id}")
                                <td data-crud-field="{{ $name }}">
                                    <select class="form-select form-select-sm @error($name) is-invalid @enderror"
                                        aria-label="{{ $attribute->name }}" wire:model="{{ $name }}">
                                        <option value="">Choose…</option>
                                        @foreach ($attribute->options as $option)
                                            <option value="{{ $option->id }}">{{ $option->value }}</option>
                                        @endforeach
                                    </select>
                                    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </td>
                            @endforeach
                            @foreach ($food ? [['compare_at_rupees', 'number', 'Optional', 'Original price'], ['price_rupees', 'number', '0.00', 'Selling price']]
                                : [['compare_at_rupees', 'number', 'Optional', 'Original price'], ['price_rupees', 'number', '0.00', 'Selling price'], ['stock_qty', 'number', '0', 'Stock'], ['sku', 'text', 'Optional', 'SKU']] as [$key, $type, $ph, $label])
                                @php($name = "newVariants.{$i}.{$key}")
                                <td data-crud-field="{{ $name }}">
                                    <input type="{{ $type }}" placeholder="{{ $ph }}" aria-label="{{ $label }}"
                                        @if ($type === 'number') min="0" step="{{ $key === 'stock_qty' ? '1' : '0.01' }}" @endif
                                        class="form-control form-control-sm @error($name) is-invalid @enderror"
                                        wire:model="{{ $name }}">
                                    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </td>
                            @endforeach
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    wire:click="removeVariantRow({{ $i }})" aria-label="Remove this variation">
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
        <i class="fa-solid fa-plus me-1"></i> Add a variation
    </button>
    <small class="form-text f-light d-block mt-1">
        {{ $food ? 'Add each portion you serve, such as Half and Full, with its own price.' : 'Add only the combinations you sell.' }} A photo for each variation can be added after saving.
    </small>
@endif

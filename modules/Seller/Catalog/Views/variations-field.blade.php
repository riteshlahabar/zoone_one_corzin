{{-- A Variable product's variations (CollectsNewVariants). Add: rows saved with
     the product. Edit: a pointer to the Variations card below. --}}
@php($axes = $this->variationAttributes())
{{-- A food portion has no stock count or SKU (decisions #51, #58). --}}
@php($food = $this->foodForm())

{{-- Their options belong to the subcategory, which is optional otherwise. --}}
@if ($this->noSubcategoryChosen())
    <div id="field-variations" class="alert alert-light-warning mb-0" role="status">
        <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>{{ $this->subcategoryNeededFor() }}
    </div>
@endif
@if ($this->isEditing())
    @php($count = $this->existingVariantCount())
    <div class="d-flex flex-wrap align-items-center gap-3 mt-2">
        <span class="badge badge-light-primary f-14">{{ $count }} {{ Str::plural('variation', $count) }}</span>
        <a href="#item-variants" class="btn btn-outline-primary btn-sm">
            <i class="fa-solid fa-layer-group me-1"></i> {{ $count ? 'Manage variations' : 'Add a variation' }}
        </a>
        <span class="f-light f-12">Variations are edited in the Variations card at the bottom of this page.</span>
    </div>
@elseif ($this->noSubcategoryChosen())
    {{-- Said above; the rows typed so far come back with the subcategory. --}}
@elseif ($axes->isEmpty())
    <div id="field-variations" class="alert alert-light-warning mb-0">
        This subcategory has no variation options (such as size or colour) yet. Please contact ZooneOne, or make it a {{ $food ? 'dish with one portion' : 'simple product' }}.
    </div>
@else
    @error('newVariants')<div class="alert alert-light-danger py-2" data-crud-field="newVariants">{{ $message }}</div>@enderror
    @foreach ($newVariants as $i => $row)
        <div class="border rounded p-3 mb-3" wire:key="new-variation-{{ $row['key'] ?? $i }}">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                <h6 class="f-w-600 mb-0">{{ $food ? 'Portion' : 'Variation' }} {{ $i + 1 }}</h6>
                <button type="button" class="btn btn-sm btn-outline-danger"
                    wire:click="removeVariantRow({{ $i }})" aria-label="Remove this variation">
                    <i class="fa-solid fa-trash-can"></i> Remove
                </button>
            </div>
            <div class="row g-2">
                @foreach ($axes as $attribute)
                    @php($name = "newVariants.{$i}.options.{$attribute->id}")
                    <div class="col-6 col-md-4 col-xl" data-crud-field="{{ $name }}">
                        <label class="form-label mb-1" for="{{ $name }}">{{ $attribute->name }} <span class="text-danger">*</span></label>
                        <select id="{{ $name }}" class="form-select form-select-sm @error($name) is-invalid @enderror" wire:model="{{ $name }}">
                            <option value="">Choose…</option>
                            @foreach ($attribute->options as $option)
                                <option value="{{ $option->id }}">{{ $option->value }}</option>
                            @endforeach
                        </select>
                        @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                @endforeach
                @foreach (array_filter([
                    ['compare_at_rupees', 'number', 'Optional', 'Original price (₹)', false],
                    ['price_rupees', 'number', '0.00', 'Selling price (₹)', true],
                    $food ? null : ['stock_qty', 'number', '0', 'Stock', true],
                    $food ? null : ['sku', 'text', 'Optional', 'SKU', false],
                ]) as [$key, $type, $ph, $label, $required])
                    @php($name = "newVariants.{$i}.{$key}")
                    <div class="col-6 col-md-4 col-xl" data-crud-field="{{ $name }}">
                        <label class="form-label mb-1" for="{{ $name }}">{{ $label }} @if ($required)<span class="text-danger">*</span>@endif</label>
                        <input id="{{ $name }}" type="{{ $type }}" placeholder="{{ $ph }}"
                            @if ($type === 'number') min="0" step="{{ $key === 'stock_qty' ? '1' : '0.01' }}" @endif
                            class="form-control form-control-sm @error($name) is-invalid @enderror"
                            wire:model="{{ $name }}">
                        @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                @endforeach
                @include('seller-catalog::receive-line', ['model' => "newVariants.{$i}.price_rupees", 'input' => "newVariants.{$i}.price_rupees", 'for' => 'unit'])
            </div>
            @include('seller-catalog::variation-photos', ['key' => $row['key'] ?? '', 'tiles' => $this->variationPhotoTiles($row),
                'countError' => $errors->first("newVariants.{$i}.photos")])
        </div>
    @endforeach
    <button type="button" class="btn btn-outline-primary btn-sm" wire:click="addVariantRow">
        <i class="fa-solid fa-plus me-1"></i> Add a variation
    </button>
    <small class="form-text f-light d-block mt-1">
        {{ $food ? 'Add each portion you serve, such as Half and Full, with its own price.' : 'Add only the combinations you sell.' }} Photos are optional: up to {{ \App\Actions\Catalog\SaveItemPhotosAction::MAX }} for each, JPG, PNG or WebP, 10 MB each. A variation without photos shows the {{ $this->words()->product }} photos.
    </small>
@endif

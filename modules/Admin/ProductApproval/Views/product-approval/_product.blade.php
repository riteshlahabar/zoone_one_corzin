{{-- The whole product as stored: a new one, or the version customers see now. --}}
@php
    use App\Enums\BusinessType;
    use App\Support\ItemPhotoUrl;
    use App\Support\SpecificationText;
    $food = $item->businessType() === BusinessType::Food;
    $variable = $item->isVariable();
    $urls = fn ($row) => collect([$row->image_path])->merge($row->images->pluck('path'))->map(fn ($path) => ItemPhotoUrl::for($path))->filter()->unique()->values()->all();
    $facts = array_filter([
        'Product type' => $item->product_type->label(),
        'Selling price' => $variable ? null : $item->price()->format(),
        'Original price (MRP)' => $variable ? null : ($item->originalPrice()?->format() ?? 'Not given'),
        'Selling unit' => $variable ? null : $item->unit_label,
        'Stock' => $variable || $food ? null : (string) ($item->stock_qty ?? 'Not counted'),
        ($food ? 'Available' : 'In stock') => $variable ? null : ($item->is_in_stock ? 'Yes' : 'No'),
        'SKU' => $item->sku,
        'Category' => $item->category?->parent?->name,
        'Subcategory' => $item->category?->name,
        'GST rate' => $item->gstRate?->name ?? 'Category default',
        'HSN/SAC code' => $item->hsn_code ?? 'Not given',
        'Most per order' => $item->max_per_order === null ? 'No limit' : (string) $item->max_per_order,
        'Food type' => $food ? $item->foodType()->label() : null,
        'Preparation time' => $item->prep_minutes ? $item->prep_minutes.' min' : null,
    ], fn ($value) => $value !== null && $value !== '');
    $specs = $item->specificationRows();
    $specHtml = SpecificationText::html($item->specifications);
    $specRows = SpecificationText::rows($item->specifications);
@endphp
<div class="card" data-product-card>
    <div class="card-header pb-0">
        <h5 class="mb-0">{{ $request === null ? 'Product' : 'The product customers see now' }}</h5>
    </div>
    <div class="card-body">
        <p class="f-light f-12 mb-2">Photos</p>
        @include('admin::product-approval._photos', ['urls' => $urls($item), 'group' => 'product-photos', 'title' => $item->name])

        <hr>
        <div class="row g-3">
            @foreach ($facts as $label => $value)
                <div class="col-6 col-md-4 text-break">
                    <p class="f-light f-12 mb-1">{{ $label }}</p>
                    <p class="mb-0 f-w-500">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <hr>
        @foreach (['Short description' => $item->short_description, 'Description' => $item->description] as $label => $text)
            <p class="f-light f-12 mb-1">{{ $label }}</p>
            <p class="text-break" style="white-space: pre-line">{{ $text ?: 'Not given.' }}</p>
        @endforeach

        <p class="f-light f-12 mb-1">Return policy</p>
        <p class="text-break" style="white-space: pre-line">{{ $item->return_policy ?: 'Not given: the store’s own return policy is shown.' }}</p>

        @if ($specs !== [])
            <hr>
            <p class="f-light f-12 mb-2">Specifications of this subcategory</p>
            <div class="row g-2">
                @foreach ($specs as $spec)
                    <div class="col-md-4 text-break"><span class="f-light">{{ $spec['label'] }}:</span> <span class="f-w-500">{{ $spec['value'] }}</span></div>
                @endforeach
            </div>
        @endif

        @if (filled($specHtml) || $specRows !== [])
            <hr>
            <p class="f-light f-12 mb-2">Other specifications</p>
            <div class="text-break">
                @if (filled($specHtml))
                    {!! $specHtml !!}
                @else
                    @foreach ($specRows as $row)
                        <p class="mb-1"><strong>{{ $row['label'] }}:</strong> {{ $row['value'] }}</p>
                    @endforeach
                @endif
            </div>
        @endif
    </div>
</div>

@if ($item->variants->isNotEmpty())
    <div class="card">
        <div class="card-header pb-0">
            <h5 class="mb-0">{{ $food ? 'Portions' : 'Variations' }} ({{ $item->variants->count() }})</h5>
        </div>
        <div class="card-body table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr>
                    <th scope="col">Option</th><th scope="col">Photos</th><th scope="col" class="text-end">Original</th><th scope="col" class="text-end">Selling</th>
                    @unless ($food)<th scope="col">SKU</th><th scope="col" class="text-end">Stock</th>@endunless
                    <th scope="col">{{ $food ? 'Available' : 'In stock' }}</th>
                </tr></thead>
                <tbody>
                    @foreach ($item->variants as $variant)
                        <tr>
                            <td class="text-break">
                                <span class="f-w-600">{{ $variant->unit_label }}</span>
                                @foreach ($variant->attributeValues as $choice)
                                    <span class="d-block f-12 f-light">{{ $choice->attribute?->name }}: {{ $choice->option?->value }}</span>
                                @endforeach
                            </td>
                            <td>
                                @if ($urls($variant) === [])
                                    <span class="f-light f-12">Main photos</span>
                                @else
                                    @include('admin::product-approval._photos', ['urls' => $urls($variant), 'group' => 'variant-'.$variant->id, 'title' => $variant->unit_label])
                                @endif
                            </td>
                            <td class="text-end">{{ $variant->originalPrice()?->format() ?? '—' }}</td>
                            <td class="text-end">{{ $variant->price()->format() }}</td>
                            @unless ($food)
                                <td>{{ $variant->sku ?? '—' }}</td>
                                <td class="text-end">{{ $variant->stock_qty ?? '—' }}</td>
                            @endunless
                            <td>{{ $variant->is_in_stock ? 'Yes' : 'No' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

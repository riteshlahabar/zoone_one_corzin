{{--
    The product cards on /stores/{id}. Expects: $shelf, one page of items sorted
    by subcategory, then name, and $inCart, item id => quantity in the cart. The
    subcategory is a label on the card, not a heading between rows, so the cards
    always fill the grid. The photo and the name open the details page.
--}}
<div class="products">
    @foreach ($shelf as $item)
        <article class="product" wire:key="card-{{ $item->id }}">
            {{-- The item's own image URL, else the neutral placeholder. --}}
            @php($photo = (string) (\App\Support\ItemPhotoUrl::small($item->image_path) ?? ''))
            @php($hasPhoto = preg_match('#^https?://#i', $photo) === 1)
            @php($itemUrl = $item->publicUrl())
            @php($tag = \App\Support\PriceTag::for($item))
            {{-- Outside the link, so a tap saves without opening the product. A service is booked, not saved. --}}
            @if ($item->kind !== \App\Enums\ItemKind::Service)
                @include('customer::engagement.card-heart', ['itemId' => $item->id])
            @endif
            <a href="{{ $itemUrl }}" wire:navigate tabindex="-1" aria-hidden="true">
                <img @class(['productphoto', 'is-placeholder' => ! $hasPhoto])
                    src="{{ $hasPhoto ? $photo : asset('assets/customer/placeholder.svg') }}"
                    alt="{{ $item->name }}" loading="lazy">
            </a>
            <div class="productbody">
                <span class="shelflabel">{{ $item->category?->name ?? 'More from this store' }}</span>
                <h4>@include('customer::catalog.food-dot', ['foodType' => $item->foodType()]) <a href="{{ $itemUrl }}" wire:navigate>{{ $item->name }}</a></h4>
                <span class="unit">{{ $item->unit_label }}</span>
                <div class="productprice">@include('customer::catalog.price-tag', ['tag' => $tag])</div>
                @include('customer::cart.card-button', [
                    'look' => 'smallbtn',
                    'itemId' => $item->id,
                    'name' => $item->name,
                    'url' => $itemUrl,
                    'service' => $item->kind === \App\Enums\ItemKind::Service,
                    'quote' => $tag->quote,
                    'variable' => $item->isVariable(),
                    'quantity' => $inCart[$item->id] ?? 0,
                ])
            </div>
        </article>
    @endforeach
</div>

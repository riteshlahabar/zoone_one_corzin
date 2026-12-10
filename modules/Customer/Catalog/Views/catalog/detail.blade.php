{{--
    Item detail — /i/{id}.

    Content is the <main> of
    `Zoone One final Design Front view/zoone_one_product_details_modern.html`.
    Header, footer and the announcement bar come from the shell and are not
    repeated here; that page's own chrome and its #zoone-demo-nav are dropped.

    What the design shows and this screen does not: a thumbnail strip, an MRP
    and a discount badge, colour and storage variants, a star rating, a review
    count and a "LOCAL DEAL" offer box. There is no second image, no MRP
    column, no variant table, no reviews table and no offers domain behind any
    of them, and CLAUDE.md forbids inventing one to decorate a page.
--}}
@php
    $seller = $item->seller;
    $category = $item->category;
    $vertical = $category?->superCategory;
    $placeholder = 'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?w=900&auto=format&fit=crop&q=90';

    // A seller-stored image_path only reaches an <img src> when it is an
    // http(s) URL, so a stored value can never become a javascript: or data:
    // URI. Anything else falls back to the design's placeholder.
    $imageUrl = static fn (?string $path): string => is_string($path) && preg_match('#^https?://#i', $path) === 1
        ? $path
        : $placeholder;
@endphp

@push('styles')
    <style>
        @include('customer::catalog.detail-css')
    </style>
@endpush

<main id="item-detail">
    <section class="detail-hero">
        <div class="wrap">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('customer.home') }}">Home</a> &rsaquo;
                <a href="{{ route('customer.categories') }}">Categories</a>
                @if ($vertical)
                    &rsaquo; {{ $vertical->name }}
                @endif
                @if ($category)
                    &rsaquo; <a href="{{ route('customer.catalog', ['category' => $category->slug]) }}">
                        {{ $category->name }}
                    </a>
                @endif
            </nav>

            <div class="product-layout">
                <div class="gallery">
                    <div class="main-photo">
                        {{-- The design's Unsplash URL stays a placeholder until a
                             seller has stored an image for this row. --}}
                        <img src="{{ $imageUrl($item->image_path) }}" alt="{{ $item->name }}">
                        <span class="zoom-note">Hover to explore image</span>
                    </div>
                </div>

                <div class="product-info">
                    <span class="store-tag">&#10022; VERIFIED LOCAL STORE</span>

                    <h1>@include('customer::catalog.food-dot', ['foodType' => $item->foodType()]) {{ $item->name }}</h1>

                    <div class="unit-line">
                        @if ($item->foodType()->hasMark())
                            <span>{{ $item->foodType()->label() }}</span>
                            <span>&middot;</span>
                        @endif
                        <span>Sold as <b>{{ $selected->unit_label }}</b></span>
                        @if ($category)
                            <span>&middot;</span>
                            <span>{{ $category->name }}</span>
                        @endif
                        @if ($selected->sku)
                            <span>&middot;</span>
                            <span>SKU {{ $selected->sku }}</span>
                        @endif
                    </div>

                    <div class="price-row">
                        <span class="detail-price">{{ $selected->price()->format() }}</span>
                    </div>
                    <div class="tax-note">Inclusive of all taxes &middot; delivery is charged at checkout</div>

                    @if ($seller->isOpenNow())
                        <p class="stock-note">&#10003; In stock &middot; {{ $seller->store_name }} is open now</p>
                    @else
                        <p class="stock-note closed">
                            &#9201; In stock &middot; {{ $seller->store_name }} is closed right now, so your
                            order will be confirmed when it reopens
                        </p>
                    @endif

                    @include('customer::catalog.detail-buy')

                    {{-- Lane B: save to wishlist. Nested so this page owns nothing about wishlists. --}}
                    <livewire:customer.engagement.wishlist-button :item-id="$item->id" :key="'wishlist-'.$item->id" />

                    <div class="delivery-box">
                        <b>&#8982; Check delivery availability</b>
                        <div class="pin-row">
                            <div class="field" data-field="pincode">
                                <label for="pincode">PIN code<span class="req">*</span></label>
                                <input id="pincode" type="text" inputmode="numeric" maxlength="6"
                                    wire:model="pincode" placeholder="Enter 6-digit PIN code">
                            </div>
                            <button type="button" wire:click="checkDelivery">Check</button>
                        </div>
                        @error('pincode')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                        @if ($deliverable !== null)
                            <p class="delivery-result {{ $deliverable ? 'yes' : 'no' }}">
                                @if ($deliverable)
                                    &#10003; {{ $seller->store_name }} delivers to {{ $pincode }}.
                                @else
                                    &#10007; {{ $seller->store_name }} does not deliver to {{ $pincode }} yet.
                                @endif
                            </p>
                        @endif
                    </div>

                    <div class="trust-row">
                        <div class="trust"><strong>&#10003; Secure Payment</strong>Safe checkout</div>
                        <div class="trust"><strong>&#8634; Easy Returns</strong>As per store policy</div>
                        <div class="trust"><strong>&#9831; Local Seller</strong>Nearby fulfilment</div>
                    </div>

                    <div class="seller-box">
                        <span class="seller-avatar">{{ mb_strtoupper(mb_substr($seller->store_name, 0, 2)) }}</span>
                        <div>
                            <b>{{ $seller->store_name }}</b>
                            <small>
                                Local store &middot; {{ $seller->city }}
                                &middot; <span class="rv-stars">&#9733;</span> {{ $storeRating->label() }}
                                @if (! $seller->minOrder()->isZero())
                                    &middot; min order {{ $seller->minOrder()->format() }}
                                @endif
                            </small>
                        </div>
                        <a href="{{ route('customer.store', ['id' => $seller->id]) }}">Visit Store &#8599;</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('customer::catalog.detail-tabs')

    @include('customer::catalog.detail-related')
</main>

@push('scripts')
    <script>
        /* The shell owns the toast; this only forwards the component's event. */
        document.addEventListener('item-notice', function (event) {
            if (event.detail && event.detail.message) {
                window.notify(event.detail.message);
            }
        });
    </script>
@endpush

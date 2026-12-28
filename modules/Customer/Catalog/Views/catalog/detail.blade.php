{{--
    Item detail — /i/{id}.

    Content is the <main> of
    `Zoone One final Design Front view/zoone_one_product_details_modern.html`.
    Header, footer and the announcement bar come from the shell and are not
    repeated here; that page's own chrome and its #zoone-demo-nav are dropped.

    Every block reads a real column: gallery (image_path + item_images),
    compare-at price, variants, specifications, stock, max_per_order, return
    policy, published reviews. A block whose column is empty is left out.
    Still dropped from the design: the "LOCAL DEAL" offer box (no offers
    domain behind it).
--}}
@php
    $seller = $item->seller;
    $category = $item->category;
    // The breadcrumb's business type: Product, Food or Service.
    $vertical = $category?->businessType();
    $placeholder = asset('assets/customer/placeholder.svg');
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
                    &rsaquo; {{ $vertical->label() }}
                @endif
                @if ($category)
                    &rsaquo; <a href="{{ route('customer.catalog', ['category' => $category->slug]) }}">
                        {{ $category->name }}
                    </a>
                @endif
            </nav>

            <div class="product-layout">
                @include('customer::catalog.detail-gallery')

                <div class="product-info">
                    <span class="store-tag">&#10022; VERIFIED LOCAL STORE</span>

                    <h1>@include('customer::catalog.food-dot', ['foodType' => $item->foodType()]) {{ $item->name }}</h1>

                    <p class="sold-by">Sold by
                        <a href="{{ route('customer.store', ['id' => $seller->id]) }}">{{ $seller->store_name }}</a>
                        @if (! $itemRating->isUnrated())
                            &middot; <span class="rv-stars">&#9733;</span> {{ $itemRating->label() }}
                        @endif
                    </p>

                    <div class="unit-line">
                        @if ($item->foodType()->hasMark())
                            <span>{{ $item->foodType()->label() }}</span>
                            <span>&middot;</span>
                        @endif
                        <span>Sold as <b>{{ $selected->unit_label }}</b></span>
                        {{-- Food (decision #51): the item's own preparation time, else the store's. --}}
                        @if ($item->prep_minutes !== null)
                            <span>&middot;</span>
                            <span>Ready in about <b>{{ $item->prep_minutes }} min</b></span>
                        @endif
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
                        @if ($compareAt !== null)
                            <span class="old-price">{{ $compareAt['was']->format() }}</span>
                            @if ($compareAt['percentOff'] > 0)
                                <span class="discount">{{ $compareAt['percentOff'] }}% OFF</span>
                            @endif
                        @endif
                    </div>
                    <div class="tax-note">
                        Inclusive of all taxes &middot;
                        {{ \App\Support\DeliveryText::forStore($seller) }}
                    </div>

                    @if ($item->isPaused())
                        <p class="stock-note closed">&#10007; Not available right now</p>
                    @elseif ($soldOut)
                        <p class="stock-note closed">&#10007; Out of stock</p>
                    @elseif ($seller->isOpenNow())
                        <p class="stock-note">&#10003; {{ $item->businessType() === \App\Enums\BusinessType::Food ? 'Available' : 'In stock' }} &middot; {{ $seller->store_name }} is open now</p>
                    @else
                        <p class="stock-note closed">
                            &#9201; {{ $item->businessType() === \App\Enums\BusinessType::Food ? 'Available' : 'In stock' }} &middot; {{ $seller->store_name }} is closed right now, so your
                            order will be confirmed when it reopens
                        </p>
                    @endif

                    @include('customer::catalog.detail-buy')

                    {{-- Lane B: save to wishlist. Nested so this page owns nothing about wishlists. --}}
                    <div class="save-row">
                        <livewire:customer.engagement.wishlist-button :item-id="$item->id" :key="'wishlist-'.$item->id" />
                        @include('customer::engagement.share-button', [
                            'name' => $item->name,
                            'url' => $item->publicUrl(),
                            'shareClass' => 'btn light share-btn',
                        ])
                    </div>

                    <div class="delivery-box">
                        <b>&#8982; Check {{ $seller->delivery_type->allowsDelivery() ? 'delivery' : 'pickup' }} availability</b>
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
                                    &#10003; {{ $seller->store_name }} {{ $seller->delivery_type->allowsDelivery() ? 'delivers to' : 'sells to' }} {{ $pincode }}.
                                @else
                                    &#10007; {{ $seller->store_name }} does not {{ $seller->delivery_type->allowsDelivery() ? 'deliver to' : 'sell to' }} {{ $pincode }} yet.
                                @endif
                            </p>
                        @endif
                    </div>

                    @php($returns = $item->return_policy ?: $seller->return_policy)
                    <div class="returns-box">
                        <b>&#8634; Return policy</b>
                        @if ($returns)
                            <p>{{ \Illuminate\Support\Str::limit($returns, 160) }}</p>
                        @else
                            <p>Returns follow {{ $seller->store_name }}'s own policy.</p>
                        @endif
                        <button type="button" wire:click="selectTab('delivery')"
                            onclick="document.querySelector('.details-tabs')?.scrollIntoView({behavior:'smooth'})">Delivery &amp; returns details</button>
                    </div>

                    <div class="trust-row">
                        <div class="trust"><strong>&#10003; Secure Payment</strong>Safe checkout</div>
                        <div class="trust"><strong>&#8634; Easy Returns</strong>As per store policy</div>
                        <div class="trust"><strong>&#9831; Local Seller</strong>Nearby fulfilment</div>
                    </div>

                    <div class="seller-box">
                        @if ($seller->logoUrl())
                            <img class="seller-avatar is-logo" src="{{ $seller->smallLogoUrl() }}" alt="{{ $seller->store_name }} logo" loading="lazy">
                        @else
                            <span class="seller-avatar">{{ mb_strtoupper(mb_substr($seller->store_name, 0, 2)) }}</span>
                        @endif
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

    @include('customer::catalog.detail-related', [
        'strip' => $storeItems,
        'heading' => 'More from '.$seller->store_name,
        'intro' => 'Other items this store has on sale now.',
        'moreUrl' => route('customer.store', ['id' => $seller->id]),
    ])

    @include('customer::catalog.detail-related', [
        'strip' => $related->reject(fn ($other) => $storeItems->contains('id', $other->id))->values(),
        'heading' => 'You may also like',
        'intro' => 'More from '.($category?->name ?? 'this category').' at local stores.',
        'moreUrl' => $category ? route('customer.catalog', ['category' => $category->slug]) : null,
    ])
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

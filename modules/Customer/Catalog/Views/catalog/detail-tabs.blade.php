{{--
    The design's tab strip. Every specification below is a real column. The
    Reviews tab lists this product's own published reviews (ShowsReviews);
    1–3★ reviews awaiting an admin and hidden reviews never reach it.
--}}
<div class="wrap">
    <section class="details-tabs">
        <div class="tab-buttons" role="tablist">
            <button type="button" role="tab" wire:click="selectTab('description')"
                class="tab-btn @if ($activeTab === 'description') active @endif"
                aria-selected="{{ $activeTab === 'description' ? 'true' : 'false' }}">Description</button>

            <button type="button" role="tab" wire:click="selectTab('specifications')"
                class="tab-btn @if ($activeTab === 'specifications') active @endif"
                aria-selected="{{ $activeTab === 'specifications' ? 'true' : 'false' }}">Specifications</button>

            <button type="button" role="tab" wire:click="selectTab('reviews')"
                class="tab-btn @if ($activeTab === 'reviews') active @endif"
                aria-selected="{{ $activeTab === 'reviews' ? 'true' : 'false' }}">Reviews ({{ $itemRating->count }})</button>

            <button type="button" role="tab" wire:click="selectTab('delivery')"
                class="tab-btn @if ($activeTab === 'delivery') active @endif"
                aria-selected="{{ $activeTab === 'delivery' ? 'true' : 'false' }}">Delivery &amp; Returns</button>
        </div>

        @if ($activeTab === 'description')
            <div class="tab-panel" role="tabpanel" id="description">
                <h3>About {{ $item->name }}</h3>
                @if ($item->description)
                    <p style="white-space:pre-line">{{ $item->description }}</p>
                @else
                    <p>{{ $seller->store_name }} has not added a description for this item yet.</p>
                @endif
            </div>
        @endif

        @if ($activeTab === 'specifications')
            <div class="tab-panel" role="tabpanel" id="specifications">
                <div class="spec-grid">
                    {{-- Point 24: the subcategory's dynamic attributes first, then the seller's older label and value rows. --}}
                    @foreach ($item->specificationRows() as $spec)
                        <div class="spec"><b>{{ $spec['label'] }}</b><span>{{ $spec['value'] }}</span></div>
                    @endforeach
                    @foreach (\App\Support\SpecificationText::rows($item->specifications) as $spec)
                        <div class="spec"><b>{{ $spec['label'] }}</b><span>{{ $spec['value'] }}</span></div>
                    @endforeach
                    <div class="spec"><b>Sold as</b><span>{{ $selected->unit_label }}</span></div>
                    <div class="spec"><b>Price</b><span>{{ $selected->price()->format() }}</span></div>
                    @if ($category)
                        <div class="spec"><b>Category</b><span>{{ $category->name }}</span></div>
                    @endif
                    @if ($vertical)
                        <div class="spec"><b>Department</b><span>{{ $vertical->name }}</span></div>
                    @endif
                    @if ($item->prep_minutes)
                        <div class="spec"><b>Preparation time</b><span>About {{ $item->prep_minutes }} min</span></div>
                    @endif
                    @if ($selected->sku)
                        <div class="spec"><b>SKU</b><span>{{ $selected->sku }}</span></div>
                    @endif
                    <div class="spec">
                        <b>Sold by</b><span>{{ $seller->store_name }}, {{ $seller->city }}</span>
                    </div>
                    <div class="spec">
                        <b>Listed on</b><span>{{ \App\Support\IstDate::date($item->created_at) }}</span>
                    </div>
                </div>
                {{-- The seller's own formatted text. Unescaped only because html() has just cleaned it. --}}
                @php($specText = \App\Support\SpecificationText::html($item->specifications))
                @if ($specText !== '')
                    <div class="spec-text">{!! $specText !!}</div>
                @endif
            </div>
        @endif


        @if ($activeTab === 'reviews')
            <div class="tab-panel" role="tabpanel" id="reviews">
                @include('customer::catalog.reviews-panel', [
                    'noun' => 'product', 'name' => $item->name, 'verified' => 'Verified purchase', 'after' => 'your order is delivered',
                ])
            </div>
        @endif
        @if ($activeTab === 'delivery')
            <div class="tab-panel" role="tabpanel" id="delivery">
                <p>
                    Fulfilment for this item: <strong>{{ $seller->delivery_type->label() }}</strong>.
                    @if ($seller->delivery_type->allowsDelivery())
                        {{ $seller->store_name }} delivers within its own service area; use the PIN
                        code check above before you order.
                    @endif
                    @if ($seller->delivery_type->allowsPickup())
                        You may also collect this order from the store in {{ $seller->city }}.
                    @endif
                </p>
                <p>
                    Delivery charge:
                    <strong>{{ $seller->deliveryFee()->isZero() ? 'Free' : $seller->deliveryFee()->format() }}</strong>
                    @if (! $seller->minOrder()->isZero())
                        &middot; minimum order <strong>{{ $seller->minOrder()->format() }}</strong>
                    @endif
                </p>
                @php($returns = $item->return_policy ?: $seller->return_policy)
                <h4 class="returns-title">Returns &amp; replacement</h4>
                @if ($returns)
                    <p class="returns-text">{!! nl2br(e($returns)) !!}</p>
                @else
                    <p>Returns and warranty follow {{ $seller->store_name }}'s own policy. Contact the store before you order if you need details.</p>
                @endif
                <p>The exact charge and the fulfilment you have chosen are confirmed on the checkout screen before you pay.</p>
            </div>
        @endif
    </section>
</div>

@include('customer::catalog.reviews-styles')

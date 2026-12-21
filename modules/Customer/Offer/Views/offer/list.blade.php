{{--
    `/offers` — Offers & Deals.

    Content is the <main> of `zoone_one_offers_deals.html` only; the shell owns
    the header and footer. Cards are live seller coupons (see offer-card).
    The design's emoji category chips become the admin's super-categories, and
    its favourite heart is dropped (there is no saved-offers feature).
--}}
<main id="offersDeals" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <b>Offers &amp; Deals</b>
    </div>

    <section @class(['hero', 'has-page-banner' => $pageBanner])>
        @includeWhen($pageBanner, 'customer::shell.page-banner', ['heading' => 'Great deals. Right around you.'])
        <div class="hero-copy">
            @unless ($pageBanner)
                <div class="eyebrow">SMART SHOPPING STARTS HERE</div>
                <h1>Great deals.<br>Right around you.</h1>
                <p>Coupons from local stores and service providers that deliver to your location.</p>
            @endunless

            <div class="herofield" data-field="search">
                <label class="sr-only" for="offerSearch">Search offers</label>
                <div class="herosearch">
                    <input id="offerSearch" type="search" maxlength="80"
                        wire:model.live.debounce.500ms="search"
                        placeholder="Search offers or stores...">
                    <span class="herohint" wire:loading wire:target="search">Searching&hellip;</span>
                </div>
                @error('search')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </section>

    <section>
        <div class="sectionhead">
            <div>
                <div class="kicker">Explore by interest</div>
                <h2>Offers for every moment</h2>
                <p>Choose what you're looking for and find a deal worth enjoying.</p>
            </div>
        </div>

        <div class="quick-cats">
            <button type="button" @class(['cat', 'active' => $businessType === '']) wire:click="selectCategory('')">
                <span class="ico" aria-hidden="true">&#10022;</span> All Offers
            </button>
            @foreach ($categories as $category)
                <button type="button" @class(['cat', 'active' => $businessType === $category->id])
                    wire:click="selectCategory('{{ $category->id }}')">
                    <img class="ico" src="{{ \App\Support\CategoryImageUrl::smallOrPlaceholder($category->image_path) }}" alt="" aria-hidden="true"> {{ $category->name }}
                </button>
            @endforeach
        </div>

        <div class="feature-strip">
            <div class="feature"><span class="feature-icon" aria-hidden="true">&#8981;</span>
                <div><b>Local deals near you</b><small>Only stores that deliver to your pincode</small></div></div>
            <div class="feature"><span class="feature-icon" aria-hidden="true">&#9733;</span>
                <div><b>Real store coupons</b><small>Every offer is a live coupon set by the store</small></div></div>
            <div class="feature"><span class="feature-icon" aria-hidden="true">&#10003;</span>
                <div><b>Applied online</b><small>The code is checked on your cart or booking review</small></div></div>
        </div>

        <div class="sectionhead" style="margin-top:34px">
            <div>
                <div class="kicker">Don't miss out</div>
                <h2>Popular offers near you</h2>
                <p>{{ $offers->total() }} {{ \Illuminate\Support\Str::plural('offer', $offers->total()) }}
                    {{ $pincode !== null ? 'for pincode '.$pincode : 'available' }}.</p>
            </div>
        </div>

        <div class="toolbar">
            <div class="filters" data-field="deal">
                @foreach ($deals as $key => $label)
                    <button type="button" @class(['filter', 'active' => $deal === $key])
                        wire:click="selectDeal('{{ $key }}')">{{ $label }}</button>
                @endforeach
                @error('deal')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>
            <div class="field sortfield" data-field="sort">
                <label class="sr-only" for="offerSort">Sort offers</label>
                <select id="offerSort" wire:model.live="sort">
                    @foreach ($sorts as $key => $label)
                        <option value="{{ $key }}">Sort: {{ $label }}</option>
                    @endforeach
                </select>
                @error('sort')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>
        </div>

        @if ($offers->isEmpty())
            <div class="empty">
                <b>No matching offers found</b>
                @if ($pincode !== null)
                    Try another category or filter, or choose &ldquo;Show everywhere&rdquo; in the location box.
                @else
                    Try another category, filter or search term.
                @endif
            </div>
        @else
            <div class="grid">
                @foreach ($offers as $offer)
                    @include('customer::offer.offer-card', ['offer' => $offer, 'distance' => $audience->distanceTo($offer->seller)])
                @endforeach
            </div>
        @endif

        @include('customer::offer.pager', ['paginator' => $offers])
    </section>
</main>

@include('customer::offer.list-styles')

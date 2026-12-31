{{--
    `/offers/{id}` — content of `zoone_one_offer_details.html`. The design's
    "Claim this offer" modal (name + mobile → a made-up code) is replaced by
    the online flow: the store's real code with Copy, Shop now / Book now.
    The price box shows what the coupon takes off, not a product price.

    Expects: $offer, $store, $services (id => name), $isLodge, $takesRooms, $distance
--}}
@php($P = \Modules\Customer\Offer\Support\OfferPresenter::class)
<main id="offerDetails" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.offers') }}" wire:navigate>Offers &amp; Deals</a> &nbsp;&rsaquo;&nbsp;
        <b>Offer Details</b>
    </div>

    <section class="hero">
        <img src="{{ $P::image($offer, $store) }}" alt="">
        <div class="hero-label">
            <div class="eyebrow">LOCAL STORE OFFER</div>
            <h1>{{ $offer->title }}</h1>
            <p>{{ $P::summary($offer, $store) }}</p>
        </div>
    </section>

    <div class="content">
        <div>
            <section class="panel offer-main">
                <div class="offer-top">
                    <span class="badge">{{ $P::badge($offer) }}</span>
                    <span class="category">{{ $store->category?->name }}</span>
                </div>
                <h2>{{ $offer->title }}</h2>
                <p class="lead">{{ $P::summary($offer, $store) }} {{ $P::appliesTo($offer, $store) }} at {{ $store->store_name }}.</p>

                <div class="price-box">
                    <div class="price">{{ $P::label($offer) }}</div>
                    <div class="old" style="text-decoration:none">{{ (int) $offer->min_order_paise > 0 ? 'Min '.$P::orderWord($offer, $store).' '.$P::minOrder($offer) : 'No minimum '.$P::orderWord($offer, $store) }}</div>
                    <div class="save">{{ $P::youSave($offer, $store) }}</div>
                </div>

                <h3 class="section-title">Offer highlights</h3>
                <div class="detail-list">
                    <div class="detail-item"><span class="detail-icon" aria-hidden="true">&#9733;</span>
                        <div><b>Savings</b><small>{{ ucfirst($P::label($offer)) }} &middot; {{ $P::appliesTo($offer, $store) }}</small></div></div>
                    <div class="detail-item"><span class="detail-icon" aria-hidden="true">&#8981;</span>
                        <div><b>Local business</b><small>{{ $store->store_name }}{{ $store->city ? ' · '.$store->city : '' }}</small></div></div>
                    <div class="detail-item"><span class="detail-icon" aria-hidden="true">&#9719;</span>
                        <div><b>Offer validity</b><small>Valid until {{ $P::validUntil($offer) }}</small></div></div>
                    <div class="detail-item"><span class="detail-icon" aria-hidden="true">&#10003;</span>
                        <div><b>How to use</b><small>Code {{ $offer->code }} is applied on {{ $P::forProducts($offer) ? 'the store cart' : '' }}{{ $P::forProducts($offer) && $P::forServices($offer) ? ' or ' : '' }}{{ $P::forServices($offer) ? 'the booking review' : '' }}</small></div></div>
                </div>

                <h3 class="section-title">How to redeem this offer</h3>
                <ol class="terms">
                    <li>Tap <b>{{ $P::forProducts($offer) ? 'Shop now' : 'Book now' }}</b> — the code {{ $offer->code }} is saved for {{ $store->store_name }}.</li>
                    @if ($P::forProducts($offer))
                        <li>Add products from this store to your cart{{ (int) $offer->min_order_paise > 0 ? ' worth '.$P::minOrder($offer).' or more' : '' }}.</li>
                    @endif
                    @if ($P::forServices($offer) && $isLodge)
                        <li>Choose your dates and rooms{{ (int) $offer->min_order_paise > 0 ? ' (total of '.$P::minOrder($offer).' or more)' : '' }}.</li>
                    @elseif ($P::forServices($offer))
                        <li>For a service, choose the service, package and time{{ (int) $offer->min_order_paise > 0 ? ' (package of '.$P::minOrder($offer).' or more)' : '' }}.</li>
                    @endif
                    <li>The code is applied on your {{ $isLodge ? '' : 'cart or ' }}booking review — you can also type it in there.</li>
                    <li>The discount is shown before you pay, and comes off the store's price.</li>
                </ol>

                <h3 class="section-title">Terms &amp; conditions</h3>
                <ul class="terms">
                    <li>Valid from {{ \App\Support\IstDate::dateTime($offer->starts_at) }} to {{ \App\Support\IstDate::dateTime($offer->ends_at) }}.</li>
                    <li>Valid only at {{ $store->store_name }}, {{ $P::minOrderPhrase($offer, $store) }}.</li>
                    <li>{{ (int) $offer->per_customer_limit }} {{ \Illuminate\Support\Str::plural('use', (int) $offer->per_customer_limit) }} per customer.</li>
                    @if ($offer->first_order_only)
                        <li>For your first {{ $isLodge ? 'booking' : 'order or booking' }} with this store only.</li>
                    @endif
                    <li>One coupon per {{ $isLodge ? 'booking' : 'order or booking' }}; it cannot be exchanged for cash.</li>
                </ul>
            </section>

            <div class="panel business">
                @if ($store->logoUrl())
                    <img src="{{ $store->smallLogoUrl() }}" alt="{{ $store->store_name }} logo">
                @else
                    <span class="initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($store->store_name, 0, 1)) }}</span>
                @endif
                <div>
                    <b>{{ $store->store_name }}</b>
                    <small>{{ $store->category?->name }}{{ $store->city ? ' · '.$store->city : '' }}@if ($distance !== null)<br>{{ $distance }} away @endif</small>
                </div>
                <a href="{{ route('customer.store', $store->id) }}" wire:navigate>View store &#8599;</a>
            </div>
        </div>

        @include('customer::offer.details-aside')
    </div>
</main>

@include('customer::offer.details-styles')

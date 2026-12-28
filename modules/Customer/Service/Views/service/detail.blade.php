{{--
    `/services/{id}` — content is the <main> of `zoone_one_service_details.html`.
    Page CSS is the design's, scoped to #serviceDetail. Photos are the cover
    then item_images, via ItemPhotoUrl, falling back to the neutral placeholder.
--}}
@php
    $seller = $service->seller;
    $category = $service->category;
    $placeholder = asset('assets/customer/placeholder.svg');
    $safe = static fn (?string $p): ?string => \App\Support\ItemPhotoUrl::for($p);
    // Cover (image_path) first, then the gallery rows by position.
    $paths = collect([$service->image_path])->merge($service->images->pluck('path'))
        ->filter($safe)->unique()->values();
    $photos = $paths->map($safe);
    if ($photos->isEmpty()) { $photos = collect([$placeholder]); }
    $duration = \App\Support\ServiceDuration::across($service->packages);
    $price = \App\Support\Money::fromPaise((int) $package->price_paise);
    $drop = \App\Support\PriceDrop::percent((int) $package->price_paise, $package->compare_at_price_paise);
@endphp
<main id="serviceDetail" class="wrap" x-data="{ photo: @js($photos->first()) }">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.services') }}" wire:navigate>Services</a> &nbsp;&rsaquo;&nbsp;
        @if ($category)
            <a href="{{ route('customer.services.category', ['category' => $category->slug]) }}" wire:navigate>{{ $category->name }}</a> &nbsp;&rsaquo;&nbsp;
        @endif
        <b>{{ $service->name }}</b>
    </div>

    <section class="hero">
        <div>
            <div class="eyebrow">{{ mb_strtoupper($category?->name ?? 'Professional services') }}</div>
            <h1>{{ $service->name }}</h1>
            <p>Book {{ $seller->store_name }} at a time that works for you.</p>
        </div>
        <div class="hero-art">
            <img src="{{ $photos->first() }}" alt="{{ $service->name }}">
            <div class="float one">&check; Verified provider</div>
            @unless ($rating->isUnrated())
                <div class="float two">&#9733; {{ number_format($rating->average, 1) }} customer rating</div>
            @endunless
        </div>
    </section>

    <section class="section">
        <div class="detail-layout">
            <div>
                <div class="gallery">
                    <div class="gallery-main">
                        @if ($photos->first() === $placeholder)
                            <img src="{{ $placeholder }}" alt="{{ $service->name }}">
                        @else
                            <a href="{{ $photos->first() }}" :href="photo" style="display:block;height:100%;cursor:zoom-in" aria-label="View {{ $service->name }} larger"
                                data-viewer="{{ $service->name }}" data-viewer-items="{{ $photos->toJson() }}"><img src="{{ $photos->first() }}" :src="photo" alt="{{ $service->name }}"></a>
                        @endif
                        {{-- The same corner as on the cards: a service has no wishlist heart to sit beside. --}}
                        @include('customer::engagement.share-button', ['name' => $service->name, 'url' => $service->publicUrl()])
                    </div>
                    @if ($photos->count() > 1)
                        <div class="thumbs">
                            @foreach ($photos as $photo)
                                <button type="button" :class="photo === @js($photo) && 'active'" x-on:click="photo = @js($photo)">
                                    <img src="{{ \App\Support\ItemPhotoUrl::small($paths[$loop->index]) }}" alt="{{ $service->name }} photo {{ $loop->iteration }}" loading="lazy"></button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="provider-head">
                    <span class="avatar monogram" aria-hidden="true">{{ mb_substr($seller->store_name, 0, 1) }}</span>
                    <div><b>{{ $seller->store_name }}</b><small>{{ $category?->name }} &middot; {{ $seller->city }}</small></div>
                    <span class="verified">&check; VERIFIED</span>
                </div>

                <h2 class="service-title">{{ $service->name }}</h2>
                <div class="meta">
                    <span class="rating">&#9733; {{ $itemRating->label() }}</span>
                    @if ($duration->isKnown()) <span>&#9711; {{ $duration->label() }}</span> @endif
                    @if ($service->serves_at_customer) <span>&check; Home visit</span> @endif
                    @if ($service->serves_at_provider) <span>&#8982; At the provider</span> @endif
                </div>
                @if ($service->description)
                    <p class="intro">{{ $service->description }}</p>
                @endif
                <div class="chips">
                    <span class="chip">Verified provider</span>
                    <span class="chip">Pay after service</span>
                    <span class="chip">Free cancellation before the visit</span>
                </div>
            </div>

            @include('customer::service.detail-booking-card')
        </div>
    </section>

    <section class="section" style="padding-top:0">
        <div class="content-grid">
            <div>
                <div class="tabs" role="tablist">
                    <button type="button" class="{{ $tab === 'packages' ? 'active' : '' }}" wire:click="$set('tab','packages')">Packages</button>
                    <button type="button" class="{{ $tab === 'about' ? 'active' : '' }}" wire:click="$set('tab','about')">About service</button>
                    <button type="button" class="{{ $tab === 'reviews' ? 'active' : '' }}" wire:click="$set('tab','reviews')">Reviews ({{ $itemRating->count }})</button>
                </div>
                @include('customer::service.detail-tabs')
            </div>
            <aside>
                <div class="side-card">
                    <h3>About the provider</h3>
                    <div class="info-row"><span class="info-icon">&check;</span><span><b>Verified business</b><br>Approved by {{ \App\Support\BusinessName::current() }}</span></div>
                    <div class="info-row"><span class="info-icon">&#9733;</span><span><b>{{ $rating->isUnrated() ? 'No ratings yet' : number_format($rating->average, 1).' average rating' }}</b><br>{{ $rating->label() }}</span></div>
                    <div class="info-row"><span class="info-icon">&#8982;</span><span><b>Service area</b><br>{{ app(\App\Support\CoverageSummary::class)->for($seller) }}</span></div>
                    <div class="info-row"><span class="info-icon">&#9711;</span><span><b>Business hours</b><br>Today {{ $seller->tradingHours()->todayLabel() }}</span></div>
                </div>
                @if ($service->serves_at_customer && $service->visit_fee_paise > 0)
                    <div class="side-card">
                        <h3>Visit fee</h3>
                        <p>{{ \App\Support\Money::fromPaise((int) $service->visit_fee_paise)->format() }} is added when the provider comes to your address.</p>
                    </div>
                @endif
            </aside>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="section" style="padding-top:0">
            <div class="sectionhead">
                <div>
                    <div class="eyebrow" style="color:var(--orange)">YOU MAY ALSO LIKE</div>
                    <h2>Similar services</h2>
                    <p>More providers in {{ $category?->name }}.</p>
                </div>
                <a class="textlink" href="{{ route('customer.services.category', ['category' => $category->slug]) }}" wire:navigate>View all &#8599;</a>
            </div>
            <div class="related">
                @foreach ($related as $other)
                    <div class="related-cell" wire:key="related-{{ $other->id }}">
                        @include('customer::engagement.card-heart', ['itemId' => $other->id])
                        @include('customer::engagement.share-button', ['name' => $other->name, 'url' => $other->publicUrl()])
                        <a class="related-card" href="{{ route('customer.services.show', ['id' => $other->id]) }}" wire:navigate>
                            <img src="{{ \App\Support\ItemPhotoUrl::small($other->image_path) ?? $placeholder }}" alt="{{ $other->name }}" loading="lazy">
                            <div><b>{{ $other->name }}</b>
                                <small>{{ $other->isQuotationOnly() ? 'Price on quotation' : 'From '.\App\Support\Money::fromPaise((int) $other->packages->min('price_paise'))->format() }} &middot; {{ $other->seller?->store_name }}</small></div>
                        </a>
                        <div class="related-buttons">
                            @include('customer::service.card-buttons', [
                                'look' => 'relatedbtn',
                                'itemId' => (int) $other->id,
                                'name' => $other->name,
                                'url' => $other->publicUrl(),
                                'quote' => $other->isQuotationOnly(),
                            ])
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</main>

@include('customer::catalog.reviews-styles')
@include('customer::shell.notify-script')
@push('styles')
    <style>
        #serviceDetail{--soft:#f7f6fc}
        #serviceDetail .monogram{display:grid;place-items:center;background:#f0eaff;color:var(--purple);font-weight:900;font-size:20px}
        #serviceDetail .package.chosen{border-color:var(--purple);background:#faf8ff}
        #serviceDetail .package del{color:var(--muted);font-size:12px;margin-left:6px}
        #serviceDetail .notice{font-size:12px;margin:8px 0 0}
        #serviceDetail .break-notice{color:var(--muted)}
        #serviceDetail .notice.ok{color:var(--green)}
        #serviceDetail .notice.bad{color:var(--red)}
        #serviceDetail textarea{width:100%;min-height:96px;border:1px solid var(--line);border-radius:11px;padding:11px;margin-top:10px}
        #serviceDetail .empty-slots{grid-column:1/-1;font-size:12px;color:var(--muted)}
        @include('customer::service.css.detail')
    </style>
@endpush

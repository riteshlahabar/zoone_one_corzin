{{-- Business details, photos, reviews and buying information. A tab without anything to show is left out.
     Expects: $trader, $isStore, $detail, $dealsIn --}}
@php
    use App\Trader\TraderDetailRules;

    $photos = $trader->photoUrls();
    $business = array_filter([
        'Business name' => $trader->name(),
        'Supplier category' => implode(', ', $dealsIn),
        'Business type' => $detail?->supplier_type->label(),
        'Operating location' => $trader->location(),
        'Years in business' => $detail?->yearsLabel(),
        'Verification status' => $isStore ? 'Verified' : null,
        'Typical minimum order' => $detail?->minimumOrder(),
        'Supply arrangement' => $detail?->pickup_delivery,
    ], filled(...));
    $buying = array_filter([
        'Minimum order quantity' => $detail?->minimumOrder(),
        ...array_combine(TraderDetailRules::BUYING, array_map(fn (string $key): ?string => $detail?->{$key}, array_keys(TraderDetailRules::BUYING))),
    ], filled(...));
    $tabs = array_filter([
        'business' => 'Business details',
        'gallery' => $photos === [] ? null : 'Photos',
        'reviews' => 'Buyer reviews',
        'terms' => $buying === [] ? null : 'Buying information',
    ]);
@endphp
<section class="section tabs-section">
    <div class="card" x-data="{ tab: 'business' }">
        <div class="tabs" role="tablist">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" @class(['active' => $loop->first])
                    :class="{ active: tab === '{{ $key }}' }" :aria-selected="tab === '{{ $key }}'" x-on:click="tab = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>

        <div class="tab-content" role="tabpanel" id="panel-business" aria-labelledby="tab-business" x-show="tab === 'business'">
            <h3>Business information</h3>
            <div class="detail-grid">
                @foreach ($business as $label => $value)
                    <div class="detail"><small>{{ $label }}</small><b @class(['ok' => $label === 'Verification status'])>{{ $value }}</b></div>
                @endforeach
            </div>
        </div>

        @isset($tabs['gallery'])
            <div class="tab-content" role="tabpanel" id="panel-gallery" aria-labelledby="tab-gallery" x-show="tab === 'gallery'" x-cloak>
                <h3>Business and product photos</h3>
                <div class="gallery">
                    @foreach ($photos as $photo)
                        <a href="{{ $photo }}" target="_blank" rel="noopener"><img src="{{ $photo }}" alt="Photo {{ $loop->iteration }} of {{ $trader->name() }}" loading="lazy"></a>
                    @endforeach
                </div>
            </div>
        @endisset

        <div class="tab-content" role="tabpanel" id="panel-reviews" aria-labelledby="tab-reviews" x-show="tab === 'reviews'" x-cloak>
            @if ($isStore)
                <livewire:customer.engagement.open-reviews :seller-id="$trader->id()" heading="Buyer reviews" :review-subject="$trader->name()" :key="'reviews-'.$trader->key()" />
            @else
                <livewire:customer.engagement.open-reviews :place-id="$trader->id()" heading="Buyer reviews" :review-subject="$trader->name()" :key="'reviews-'.$trader->key()" />
            @endif
        </div>

        @isset($tabs['terms'])
            <div class="tab-content" role="tabpanel" id="panel-terms" aria-labelledby="tab-terms" x-show="tab === 'terms'" x-cloak>
                <h3>Buying information</h3>
                <div class="detail-grid">
                    @foreach ($buying as $label => $value)
                        <div class="detail"><small>{{ $label }}</small><b>{{ $value }}</b></div>
                    @endforeach
                </div>
                <p>@if ($isStore)Submitting an enquiry does not place an order or guarantee stock or price. @endif
                    Confirm product quality, final price, quantity, payment and delivery arrangements directly with the supplier.</p>
            </div>
        @endisset
    </div>
</section>

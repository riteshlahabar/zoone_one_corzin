{{--
    One petrol pump in the list, in the design's .pump layout. What it has no data
    for is left out. The name's link covers the card (shell.card-link-css).
    Expects: $pump (App\Pump\PumpStation)
--}}
@php
    use App\Enums\PumpFuelFamily;

    $offer = $pump->offer;
    [$hasEv, $hasCng] = [$offer->offers(PumpFuelFamily::Ev), $offer->offers(PumpFuelFamily::Cng)];
    $forSale = $offer->fuelsForSale();
    $badge = match (true) {
        $hasEv && $forSale->isNotEmpty() => 'FUEL + EV',
        $hasEv => 'EV CHARGING',
        $hasCng => 'CNG AVAILABLE',
        default => null,
    };
    $today = $pump->todayLabel();
    $chargers = $offer->chargersInUse()->map(fn ($charger) => strtoupper(strtok($charger->type->label(), ' ')).' '.$charger->power().' kW')->unique();
@endphp
<article class="pump card-opens" wire:key="{{ $pump->key() }}">
    <div class="pump-photo">
        <img src="{{ $pump->smallImageUrl() }}" alt="{{ $pump->name }}" loading="lazy">
        @if ($badge !== null)<span>{{ $badge }}</span>@endif
    </div>
    <div class="pump-main">
        <div class="pump-title">
            <h3><a class="card-link" href="{{ $pump->url() }}" wire:navigate>{{ $pump->name }}</a></h3>
            @if ($pump->isStore)<span class="verified">&check; VERIFIED</span>@endif
        </div>
        <div class="pump-meta">
            <span>&#8982; {{ $pump->areaLabel() }}@if ($pump->distanceLabel() !== null) &middot; {{ $pump->distanceLabel() }} away @endif</span>
            @if ($today !== null)<span>&#9719; {{ $today }}</span>@endif
            @unless ($pump->rating->isUnrated())<span>&#9733; {{ $pump->rating->stars() }} ({{ $pump->rating->count }})</span>@endunless
        </div>
        @if ($pump->description() !== '')<p class="pump-desc">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(\App\Support\StoreDescription::plain($pump->description())), 180) }}</p>@endif
        @if ($forSale->isNotEmpty() || $chargers->isNotEmpty())
            <div class="fuel-tags">
                @foreach ($forSale as $fuel)<span class="fuel">{{ $fuel->fuel->label() }}</span>@endforeach
                @foreach ($chargers as $charger)<span class="fuel">{{ $charger }}</span>@endforeach
            </div>
        @endif
        @if ($offer->facilitiesAvailable()->isNotEmpty())
            <div class="amenities">
                @foreach ($offer->facilitiesAvailable() as $row)<span class="amenity">{{ $row->facility->label() }}</span>@endforeach
            </div>
        @endif
    </div>
    <div class="pump-side">
        @unless ($pump->rating->isUnrated())<div class="pump-rating">&#9733; {{ $pump->rating->label() }}</div>@endunless
        @if ($pump->isAllDay())
            <span class="open">OPEN 24 HOURS</span>
        @elseif ($today !== null)
            <span class="open listed">OPENING HOURS LISTED</span>
        @endif
        @if ($forSale->isNotEmpty())
            <div class="price-line">{{ $forSale->first()->fuel->label() }}<br><b>{{ $forSale->first()->price()->format() }} / {{ $forSale->first()->fuel->unit() }}</b></div>
        @endif
        <x-shop.directions class="contact" :url="$pump->directionsUrl()" :name="$pump->name" />
        <a class="profile" href="{{ $pump->url() }}" wire:navigate tabindex="-1">View Details</a>
    </div>
</article>

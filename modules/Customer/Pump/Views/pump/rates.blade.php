{{-- "Today's fuel prices": one card for petrol, diesel and CNG each. Expects: $offer (App\Pump\PumpOffer) --}}
@php
    use App\Enums\PumpFuelFamily;
@endphp
<section class="section rates">
    <div class="section-head">
        <div>
            <div class="eyebrow dark">TODAY'S FUEL PRICES</div>
            <h2>Check fuel rates before you fill</h2>
        </div>
        <span class="updated-badge"><i class="pulse"></i> Updated: {{ $offer->pricedAt() }}</span>
    </div>
    <div class="rate-grid">
        @foreach ([[PumpFuelFamily::Petrol, '⛽'], [PumpFuelFamily::Diesel, '🚚'], [PumpFuelFamily::Cng, '♻']] as [$family, $icon])
            @php($fuels = $offer->fuelsOf($family))
            @if ($fuels->isNotEmpty())
                <div @class(['rate-card', 'cng-rate' => $family === PumpFuelFamily::Cng]) wire:key="rate-{{ $family->value }}">
                    <div class="rate-head"><span class="fuel-icon" aria-hidden="true">{{ $icon }}</span>
                        <div><b>{{ $family->label() }}</b><small>Price per {{ $fuels->first()->fuel->unit() }}</small></div></div>
                    @foreach ($fuels as $fuel)
                        <div class="rate-line"><span>{{ $fuel->fuel->label() }}</span>
                            <strong>@if ($fuel->is_available){{ $fuel->price()->format() }} <em>/ {{ $fuel->fuel->unit() === 'litre' ? 'L' : 'kg' }}</em>@else<em>Not available</em>@endif</strong></div>
                    @endforeach
                    <div class="rate-foot">{{ $offer->pricedAtOf($family) }}</div>
                </div>
            @endif
        @endforeach
    </div>
</section>

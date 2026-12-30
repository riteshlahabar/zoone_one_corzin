{{-- "EV charging station": one card for each charger. Expects: $offer (App\Pump\PumpOffer) --}}
@php
    use App\Enums\PumpChargerType;
@endphp
<section class="section ev">
    <div class="section-head">
        <div>
            <div class="eyebrow green">ELECTRIC VEHICLE SUPPORT</div>
            <h2>EV charging station</h2>
            <p>Charging power, connector details and charging availability at this location.</p>
        </div>
        @if ($offer->chargersInUse()->isNotEmpty())
            <span class="available">&#9679; CHARGING AVAILABLE</span>
        @endif
    </div>
    <div class="ev-panel">
        <div class="ev-intro">
            <div class="ev-symbol" aria-hidden="true">⚡</div>
            <div><h3>Charge your electric vehicle here</h3><p>Confirm charger type, live availability and tariff with the station before arrival.</p></div>
        </div>
        <div class="ev-chargers">
            @foreach ($offer->chargers as $charger)
                @php($fast = $charger->type === PumpChargerType::DcFast)
                <div class="ev-card" wire:key="charger-{{ $charger->id }}">
                    <div class="ev-card-top"><span>{{ $fast ? 'DC FAST CHARGER' : 'AC CHARGER' }}</span>
                        @if (! $charger->is_available)<b class="off">NOT AVAILABLE</b>@elseif ($fast)<b>FAST</b>@endif</div>
                    <div class="ev-power">{{ $charger->power() }} <small>kW</small></div>
                    <p>{{ $fast ? 'DC fast charging' : 'AC charging' }}</p>
                    <div class="ev-detail"><span>Connector</span><strong>{{ $charger->connector }}</strong></div>
                    @if (filled($charger->typical_use))
                        <div class="ev-detail"><span>Typical use</span><strong>{{ $charger->typical_use }}</strong></div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>

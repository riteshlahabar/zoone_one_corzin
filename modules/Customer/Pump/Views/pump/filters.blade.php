{{-- "Filter stations" beside the list of petrol pumps; every check applies at once. Expects: $areaOptions --}}
<aside class="filters" aria-label="Filter stations">
    <div class="filter-title"><b>Filter stations</b><button type="button" wire:click="clearFilters">Clear all</button></div>
    <div class="filter-group">
        <h4>Fuel availability</h4>
        @foreach (\App\Enums\PumpFuelFamily::options() as $value => $label)
            <label class="check"><input type="checkbox" value="{{ $value }}" wire:model.live="fuels"> {{ $label }}</label>
        @endforeach
    </div>
    <div class="filter-group">
        <h4>Station status</h4>
        <label class="check"><input type="checkbox" wire:model.live="allDay"> Open 24 hours</label>
        <label class="check"><input type="checkbox" wire:model.live="verified"> Verified stations only</label>
    </div>
    <div class="filter-group">
        <h4>Facilities</h4>
        @foreach (\App\Pump\PumpFacilityFilter::cases() as $facility)
            <label class="check"><input type="checkbox" value="{{ $facility->value }}" wire:model.live="facilities"> {{ $facility->label() }}</label>
        @endforeach
    </div>
    @if ($areaOptions !== [])
        <div class="filter-group">
            <h4>Area</h4>
            @foreach ($areaOptions as $name)
                <label class="check" wire:key="area-{{ $name }}"><input type="checkbox" value="{{ $name }}" wire:model.live="areas"> {{ $name }}</label>
            @endforeach
        </div>
    @endif
    <p class="muted">Confirm live rates and operating status with the station.</p>
</aside>

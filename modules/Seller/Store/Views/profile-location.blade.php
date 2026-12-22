{{-- The shop's pin on My store → Profile. Behaviour: zooneone-shop-location.js.
     The two number boxes are what is saved; the pin, the address search and GPS
     only fill them, so the form also works without a map key. --}}
@php
    $map = $this->mapState();
    $hasKey = $map['key'] !== '';
    $typeNumbers = ! $hasKey || $errors->has('form.lat') || $errors->has('form.lng');
@endphp
<div class="w-100" data-shop-location data-key="{{ $map['key'] }}" data-own-pin="{{ $map['own'] ? '1' : '0' }}"
    data-states="{{ json_encode($map['states']) }}" x-data
    x-init="(window.zoShopLocationQueue = window.zoShopLocationQueue || []).push([$el, $wire]); if (window.zoShopLocation) window.zoShopLocation.flush()">
    <p class="f-light mb-2">
        @if ($hasKey)
            The pin is placed from your address by itself. Drag it, or press on the map, to put it exactly on your shop.
        @else
            The map cannot place the pin from your address on this website yet. At your shop, press “Use my current location”,
            or type the two numbers below.
        @endif
    </p>

    <div class="d-flex flex-wrap gap-2 mb-2">
        <button type="button" class="btn btn-outline-primary" data-shop-gps>
            <i class="fa-solid fa-location-crosshairs me-1" aria-hidden="true"></i> Use my current location
        </button>
        @if ($hasKey)
            <button type="button" class="btn btn-outline-secondary" data-shop-find>
                <i class="fa-solid fa-magnifying-glass-location me-1" aria-hidden="true"></i> Find from my address
            </button>
        @endif
    </div>

    <div wire:ignore>
        <div class="alert mb-2 d-none" role="status" aria-live="polite" data-shop-note></div>
    </div>

    <x-map.google picker class="border rounded overflow-hidden" style="height:340px" label="Your shop on the map"
        :pins="$map['pins']" :centre="$map['centre']" />

    <details class="mt-3" data-shop-numbers @if ($typeNumbers) open @endif>
        <summary class="f-w-600">Type the location in numbers</summary>
        <p class="f-light f-12 mt-2 mb-0">In Google Maps, press and hold on your shop, then copy the two numbers it shows.
            @if ($map['pins'] === []) Your shop has no map location yet, so customers see no distance. @endif</p>
        <div class="row g-3 mt-0">
            @foreach ($map['fields'] as $number)
                <div class="col-md-6" data-crud-field="form.{{ $number->key }}">
                    @include('crud.form-field', ['field' => $number])
                </div>
            @endforeach
        </div>
    </details>
</div>
<x-map.scripts />
@push('scripts')
    @foreach (['zooneone-geocode.js', 'zooneone-shop-location.js'] as $script)
        <script src="{{ asset('assets/js/'.$script) }}?v={{ filemtime(public_path('assets/js/'.$script)) }}" data-navigate-once></script>
    @endforeach
@endpush

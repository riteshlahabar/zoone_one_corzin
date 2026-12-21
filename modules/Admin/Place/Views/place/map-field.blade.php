{{-- The map of the place form. A click or a dragged marker fills the Latitude
     and Longitude fields; typing in those moves the marker. The two fields are
     what is saved, so the form also works without a map key. --}}
@php($map = $this->mapState())
<div class="w-100" x-data
    x-on:zo-map-picked="$wire.set('form.lat', $event.detail.lat, false); $wire.set('form.lng', $event.detail.lng, false)"
    x-on:change.window="if (['field-lat', 'field-lng'].includes($event.target.id) && window.zoMap) window.zoMap.place($root.querySelector('[data-zo-map]'), $wire.form.lat, $wire.form.lng)">
    <x-map.google picker class="border rounded overflow-hidden" style="height:360px"
        label="Location of the place" :pins="$map['pins']" :centre="$map['centre']" />
    @if (trim((string) config('places.google.key')) === '')
        <small class="form-text f-light d-block">The clickable map is not set up. In Google Maps, press and hold on the place,
            then copy the two numbers it shows into Latitude and Longitude.</small>
    @endif
</div>
<x-map.scripts />

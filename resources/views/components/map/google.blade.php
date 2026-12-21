{{-- The one Google map: our own places and stores as markers, nothing of
     Google's. Drawn by public/assets/js/zooneone-map.js, which also hides
     Google's points of interest and transit. With no key, or a key Google
     refuses, it is Google's free embed with the first pin.

     pins    list of {lat, lng, title, subtitle?, url?}; texts are written with
             textContent in the browser, so nothing typed can become HTML
     centre  {lat, lng} to look at when there are no pins
     picker  one draggable marker; a click or drag sends `zo-map-picked`

     A Livewire update changes only the data-* attributes; the script watches
     them, so the map itself (wire:ignore) is never rebuilt. The page also
     needs <x-map.scripts />, outside any part that appears later. --}}
@props(['pins' => [], 'centre' => null, 'label' => 'Map', 'picker' => false])
@php
    $key = trim((string) config('places.google.key'));
    $first = $pins[0] ?? null;
    $embed = match (true) {
        $first !== null => \App\Places\GoogleMapsLinks::pinEmbed((float) $first['lat'], (float) $first['lng']),
        $centre !== null => \App\Places\GoogleMapsLinks::areaEmbed((float) $centre['lat'], (float) $centre['lng']),
        default => \App\Places\GoogleMapsLinks::areaEmbed(22.5, 79.0, 4),
    };
@endphp
<div {{ $attributes }} data-zo-map data-key="{{ $key }}" data-pins="{{ json_encode($pins) }}"
    data-centre="{{ json_encode($centre) }}" data-embed="{{ $embed }}" data-label="{{ $label }}" @if ($picker) data-picker @endif
    x-data x-init="(window.zoMapQueue = window.zoMapQueue || []).push($el); if (window.zoMap) window.zoMap.flush()">
    @if ($key === '')
        <iframe title="{{ $label }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="{{ $embed }}"
            style="width:100%;height:100%;border:0;display:block"></iframe>
    @else
        <div wire:ignore data-zo-map-canvas role="region" aria-label="{{ $label }}" style="width:100%;height:100%"></div>
    @endif
</div>

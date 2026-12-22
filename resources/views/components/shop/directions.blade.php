{{-- The "Get Directions" link of a shop, on every card and page that shows one: Google Maps
     directions to its position, or to its address when it has none (Seller::directionsUrl()).
     Never inside another link. The page's own classes are passed in. --}}
@props(['url', 'name'])
<a {{ $attributes }} href="{{ $url }}" target="_blank" rel="noopener noreferrer"
    aria-label="Get Directions to {{ $name }} (opens Google Maps)">Get Directions</a>

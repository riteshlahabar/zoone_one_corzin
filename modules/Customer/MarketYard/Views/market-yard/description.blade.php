{{-- A trader's description, on the card and on the page: the only place a trader page prints it.
     Unescaped on the page only because html() has just cleaned it.
     Expects: $text (as the seller or the admin saved it), $short (bool, for a card) --}}@if ($short){{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(\App\Support\StoreDescription::plain($text)), 180) }}@else{!! \App\Support\StoreDescription::html($text) !!}@endif

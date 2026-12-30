{{-- A trader's description, on the card and on the page: the only place a trader page prints it.
     Expects: $text (as the seller or the admin typed it), $short (bool, for a card) --}}{{ $short ? \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($text), 180) : $text }}

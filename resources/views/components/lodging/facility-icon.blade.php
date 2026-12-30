{{-- The icon of a facility (App\Enums\FacilityIcon), in the panels and on the storefront.
     Decorative: the facility's name always stands beside it. --}}
@props(['icon'])
<i {{ $attributes->class(['fa-solid']) }} aria-hidden="true">{{ $icon->glyph() }}</i>

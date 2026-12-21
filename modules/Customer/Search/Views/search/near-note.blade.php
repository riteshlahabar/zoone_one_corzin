{{--
    The line above a card: how far it is and, for a store, whether it sells to
    the customer's pincode. Nothing without a chosen location.

    Expects: $found (App\Search\SearchPage), $id, $locationLabel
--}}
@php
    $distance = \App\Support\DistanceLabel::for($found->distances[$id] ?? null);
    $away = in_array($id, $found->outOfReach, true);
@endphp
@if ($distance !== null || $away)
    <p @class(['near-note', 'away' => $away])>
        @if ($distance !== null) &#8982; {{ $distance }} away @endif
        @if ($away) <span>Does not sell to pincode {{ $searchedPincode ?? $locationLabel }}</span> @endif
    </p>
@endif

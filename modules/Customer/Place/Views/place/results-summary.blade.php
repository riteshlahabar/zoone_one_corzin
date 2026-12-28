{{--
    Above the cards of both /places lists: how many it found, or why there is nothing.

    Expects: $found (NearbyPage), $unmet (?string, NearbyNote::unmet()), $km, $locationLabel,
    $fromGps, $noun ('place' or 'store'), $listed (?string, what the tab lists; null on All)
--}}
@php
    $total = $found->rows->total();
    $note = \Modules\Customer\Place\Support\NearbyNote::whenEmpty($found, $locationLabel, $km, $fromGps, $listed, $unmet);
@endphp
@if ($note !== null)
    <div class="empty" role="status"><b>{{ $note->title }}</b> {{ $note->hint }}</div>
@else
    <p class="count">
        @if ($found->capped)
            Showing the nearest {{ $total }} {{ \Illuminate\Support\Str::plural($noun, $total) }}. Search or pick a category to narrow them.
        @else
            {{ $total }} {{ \Illuminate\Support\Str::plural($noun, $total) }} found.
        @endif
    </p>
@endif

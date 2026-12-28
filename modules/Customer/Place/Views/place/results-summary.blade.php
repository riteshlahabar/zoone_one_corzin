{{--
    Above the cards of both /places lists: how far it had to look and how many
    it found, or why there is nothing.

    Expects: $found (NearbyPage), $filtered, $km, $locationLabel, $fromGps, $noun
    ('place' or 'store'), $nothing (what there is none of, mid sentence)
--}}
@php
    $total = $found->rows->total();
    $note = \Modules\Customer\Place\Support\NearbyNote::for($found, $locationLabel, $km, $filtered, $fromGps);
@endphp
@if ($total === 0)
    <div class="empty">
        @if ($filtered)
            <b>No {{ $nothing }} match your filters</b>
            We looked everywhere, not only near you. Try a different search, or clear the filters.
        @else
            <b>No {{ $nothing }} added yet</b>
            Please check again soon.
        @endif
    </div>
@else
    @if ($note !== null)
        <p class="reach-note" role="status">{{ $note }}</p>
    @endif
    <p class="count">
        @if ($found->capped)
            Showing the nearest {{ $total }} {{ \Illuminate\Support\Str::plural($noun, $total) }}. Search or pick a category to narrow them.
        @else
            {{ $total }} {{ \Illuminate\Support\Str::plural($noun, $total) }} found.
        @endif
    </p>
@endif

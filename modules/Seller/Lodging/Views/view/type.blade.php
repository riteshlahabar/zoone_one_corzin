{{-- One room type on the chosen night, with a card for each room. Expects $typeNight (RoomTypeNight), $night (LodgingNight). --}}
@php
    $type = $typeNight->type;
    $free = $typeNight->free();
    $waiting = $typeNight->waiting();
@endphp
<section class="card" wire:key="type-{{ $type->id }}" aria-label="{{ $type->name }}">
    <div class="card-header">
        <h5 class="mb-1 text-break">{{ $type->name }}</h5>
        <p class="f-light mb-0">
            @if ($type->is_active)
                {{ $type->pricePerNight()->format() }} per night · up to {{ $type->max_guests }} {{ Str::plural('guest', $type->max_guests) }} · {{ $free }} of {{ $typeNight->rooms->count() }} free{{ $waiting > 0 ? ", {$waiting} waiting for your answer" : '' }}
            @else
                Inactive: customers cannot book it. Switch it on in <a href="{{ route('seller.lodging.types') }}" wire:navigate>Room types</a>.
            @endif
        </p>
    </div>
    <ul class="rview-rooms">
        @foreach ($typeNight->rooms as $roomNight)
            @include('seller-lodging::view.room', ['roomNight' => $roomNight, 'type' => $type, 'holiday' => $night->closedDate])
        @endforeach
    </ul>
</section>

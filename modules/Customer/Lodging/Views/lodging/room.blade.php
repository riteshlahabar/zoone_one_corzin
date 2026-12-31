{{-- One room type that can be booked for the stay, with its facilities and its available rooms. Expects: $room (FreeRoomType), $picks (ids of the rooms picked) --}}
@php
    use App\Lodging\Facility;
    use App\Lodging\LodgingBill;
    use Illuminate\Support\Str;
    $type = $room->type;
    $facilities = Facility::listOf($type->facilities);
@endphp
<li class="room" wire:key="room-{{ $type->id }}">
    <div>
        <h3>{{ $type->name }}</h3>
        <p>Up to {{ $type->max_guests }} {{ Str::plural('guest', $type->max_guests) }} per room</p>
        <span class="left">{{ $room->free }} {{ Str::plural('room', $room->free) }} available</span>
    </div>
    <div class="cost">
        <b>{{ $type->pricePerNight()->format() }} <small>per night</small></b>
        <span>{{ LodgingBill::sum($room->rooms, $room->stay->nights(), $type->pricePerNight()) }}</span>
        <strong>{{ $room->total()->format() }}</strong>
    </div>
    @if ($facilities !== [])
        <div class="ldg-roomfacts">
            <h4>Facilities</h4>
            @include('customer::lodging.facilities')
        </div>
    @endif
    @include('customer::lodging.room-picks', ['found' => $room])
</li>

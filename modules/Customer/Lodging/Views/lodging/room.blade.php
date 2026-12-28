{{-- One room type that is free for the stay. Expects: $room (FreeRoomType) --}}
@php
    use App\Lodging\LodgingBill;
    use Illuminate\Support\Str;
    $type = $room->type;
@endphp
<li class="room" wire:key="room-{{ $type->id }}">
    @include('customer::lodging.photos', ['type' => $type])
    <div>
        <h3>{{ $type->name }}</h3>
        <p>Up to {{ $type->max_guests }} {{ Str::plural('guest', $type->max_guests) }} per room</p>
        <span class="left">{{ $room->free }} {{ Str::plural('room', $room->free) }} available</span>
    </div>
    <div class="cost">
        <b>{{ $type->pricePerNight()->format() }} <small>per night</small></b>
        <span>{{ LodgingBill::sum($room->rooms, $room->stay->nights(), $type->pricePerNight()) }}</span>
        <strong>{{ $room->total()->format() }}</strong>
        <button type="button" class="btn primary" wire:click="choose('{{ $type->id }}')" wire:loading.attr="disabled" aria-label="Book {{ $type->name }}">Book now</button>
    </div>
</li>

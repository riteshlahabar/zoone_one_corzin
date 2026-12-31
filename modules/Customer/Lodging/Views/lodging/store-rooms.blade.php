{{-- The Rooms tab of a lodge's `/stores/{id}`. Expects: $store, $roomTypes (with their rooms), $takesRooms --}}
@php use Illuminate\Support\Str; @endphp
<div class="tabcontent">
    <div class="sectiontitle">
        <div>
            <h3>Rooms at {{ $store->store_name }}</h3>
            @if ($takesRooms)<p>Choose your dates to see which rooms are free.</p>@endif
        </div>
        @if ($takesRooms)<a class="btn primary" href="{{ route('customer.lodging.book', ['id' => $store->id]) }}" wire:navigate>Choose dates</a>@endif
    </div>
    @unless ($takesRooms)
        <div class="shelfempty"><b>Not taking bookings right now</b>Rooms cannot be booked here at the moment.</div>
    @endunless
    <ul class="roomtypes">
        @foreach ($roomTypes as $type)
            @php($facilities = \App\Lodging\Facility::listOf($type->facilities))
            <li wire:key="room-type-{{ $type->id }}">
                @include('customer::lodging.photos', ['photos' => $type->shownPhotos(), 'title' => $type->name])
                <h4>{{ $type->name }}</h4>
                <p>Up to {{ $type->max_guests }} {{ Str::plural('guest', $type->max_guests) }} per room</p>
                <b>{{ $type->pricePerNight()->format() }} <small>per night</small></b>
                @if ($facilities !== [])
                    <div class="ldg-roomfacts">
                        <h5>Facilities</h5>
                        @include('customer::lodging.facilities')
                    </div>
                @endif
                @if ($takesRooms)
                    <a class="smallbtn cardbuy" href="{{ route('customer.lodging.book', ['id' => $store->id]) }}" wire:navigate
                        aria-label="Book Now {{ $type->name }}">Book Now</a>
                @endif
            </li>
        @endforeach
    </ul>
</div>

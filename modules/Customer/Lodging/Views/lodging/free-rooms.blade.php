{{-- The answer to the stay asked for. Expects: $free (null while something typed has to be corrected), $shown (the ones the filter lets through), $picks, $checkIn, $checkOut, $guests, $rooms --}}
@php
    use App\Support\IstDate;
    use Illuminate\Support\Str;
    $guestCount = (int) $guests.' '.Str::plural('guest', (int) $guests);
    $roomCount = (int) $rooms.' '.Str::plural('room', (int) $rooms);
@endphp
@if ($free === null)
    <p class="notice">Correct what is marked in red, then press Show available rooms.</p>
@else
    @php
        [$from, $to] = [IstDate::parse($checkIn), IstDate::parse($checkOut)];
        $nights = (int) $from->diffInDays($to);
    @endphp
    <h2 class="found" id="found">
        {{ $free->isEmpty() ? 'No available rooms' : 'Available rooms' }}
        <small>{{ IstDate::date($from) }} to {{ IstDate::date($to) }}, {{ $nights }} {{ Str::plural('night', $nights) }}, {{ $guestCount }}, {{ $roomCount }}</small>
    </h2>
    @if ($free->isEmpty())
        <p class="notice">No room type has {{ $roomCount }} free for {{ $guestCount }} on these nights. Please try other dates{{ (int) $rooms > 1 ? ' or fewer rooms' : '' }}.</p>
    @else
        @include('customer::lodging.type-filter')
        @if ((int) $rooms > 1)<p class="small pickhint">Pick {{ (int) $rooms }} rooms of one room type, then press Book now.</p>@endif
        <ul class="rooms">
            @foreach ($shown as $room)
                @include('customer::lodging.room')
            @endforeach
        </ul>
    @endif
@endif

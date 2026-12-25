{{-- One room on the chosen night: its state, who holds it, and its open/closed
     switch. Expects $roomNight (RoomNight), $type (LodgingRoomType), $holiday (bool: the store is closed that date). --}}
@php
    use App\Enums\LodgingBookingStatus;
    use App\Enums\RoomNightState;
    use App\Support\IstDate;

    $room = $roomNight->room;
    $state = $roomNight->state;
    $booking = $roomNight->booking;
    $walkIn = $roomNight->walkIn;
    $waiting = $booking?->current_status === LodgingBookingStatus::Requested;
    $open = $room->is_open && $type->is_active;
    $title = $room->title();
@endphp
<li wire:key="room-{{ $room->id }}" @class(['is-waiting' => $waiting]) data-room-state="{{ $state->label() }}">
    @include('seller-lodging::view.room-art', ['name' => $room->name, 'guests' => (int) $type->max_guests, 'tone' => $state->colour()])
    <h6>{{ $title }}</h6>
    <span class="badge badge-light-{{ $state->colour() }}"><i class="fa-solid {{ $state->icon() }}" aria-hidden="true"></i> {{ $state->label() }}</span>
    <div class="rview-line">
        @if ($state === RoomNightState::Free)
            <button type="button" class="btn btn-outline-success btn-sm" id="walk-in-{{ $room->id }}" wire:click="askNights({{ $room->id }})"
                wire:loading.attr="disabled" wire:target="askNights({{ $room->id }})" aria-label="{{ $title }}, walk-in guest">Walk-in</button>
        @elseif ($state === RoomNightState::WalkIn && $walkIn !== null)
            <span>leaves {{ IstDate::date($walkIn->check_out) }}</span>
            <button type="button" class="btn btn-outline-warning btn-sm" id="end-{{ $room->id }}" wire:click="askEnd({{ $room->id }}, {{ $walkIn->id }})"
                wire:loading.attr="disabled" wire:target="askEnd({{ $room->id }}, {{ $walkIn->id }})" aria-label="{{ $title }}, end the walk-in">End walk-in</button>
        @elseif ($booking !== null)
            <a href="{{ route('seller.lodging.show', ['id' => $booking->id]) }}" wire:navigate>{{ $waiting ? $booking->reference : $booking->contact_name }}</a>
            <span>{{ $waiting ? 'is waiting for your answer' : 'leaves '.IstDate::date($booking->check_out) }}</span>
        @elseif ($state === RoomNightState::Booked)
            <span>A customer is paying for it now</span>
        @else
            <span>{{ match (true) { ! $type->is_active => 'Room type is Inactive', ! $room->is_open => 'Open it to take guests', default => $holiday ? 'Store holiday' : '' } }}</span>
        @endif
    </div>
    @php($call = "switchRoom({$room->id}, ".($open ? 'false' : 'true').')')
    <label class="rview-switch form-switch" wire:key="switch-{{ $room->id }}-{{ $open ? 'on' : 'off' }}">
        <input class="form-check-input" type="checkbox" role="switch" id="switch-{{ $room->id }}" @checked($open) @disabled(! $type->is_active)
            wire:click.prevent="{{ $call }}" wire:loading.attr="disabled" wire:target="{{ $call }}" aria-label="{{ $title }} open for booking">
        <span>{{ $open ? 'Open' : 'Closed' }}</span>
    </label>
</li>

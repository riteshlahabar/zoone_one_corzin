{{-- Lodging → Room view: the date, then every room of each room type on that
     night. Expects $night (LodgingNight), $today, $asked (RoomNight of the open
     walk-in window, or null). It polls, so a new booking shows without a refresh. --}}
@php
    use App\Support\IstDate;
@endphp
<div class="container-fluid" wire:poll.15s>
    @if ($night->types->isEmpty())
        <div class="card">
            <div class="card-body panel-empty">
                <p class="mb-3">No rooms yet. Add a room type to see its rooms here.</p>
                <a class="btn btn-primary" href="{{ route('seller.lodging.types.create') }}" wire:navigate>Add room type</a>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-header">
                <h5 class="mb-1">Rooms on {{ $night->night->format('l') }}, {{ IstDate::date($night->night) }}</h5>
                <p class="f-light mb-0">The night of {{ IstDate::date($night->night) }}, until {{ IstDate::date($night->night->addDay()) }}.</p>
            </div>
            <div class="card-body rview-day">
                @if ($night->closedDate)
                    <div class="alert alert-light-warning mb-0 w-100" role="status">Your store is closed on this date (store holiday). Nobody can book it, so rooms with no guest show Closed.</div>
                @endif
                <div data-crud-field="date">
                    <label class="form-label" for="room-view-date">Date <span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">required</span></label>
                    <input type="date" id="room-view-date" class="form-control @error('date') is-invalid @enderror" min="{{ $today->format('Y-m-d') }}" wire:model.live="date">
                    @error('date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <p class="f-light mb-0">Guest without a booking? Press Walk-in on a free room and enter the nights.<br>
                    Switch a room to Closed and customers cannot book it. Bookings it already has stay.</p>
            </div>
        </div>

        @foreach ($night->types as $typeNight)
            @include('seller-lodging::view.type', ['typeNight' => $typeNight])
        @endforeach
    @endif

    @if ($asked !== null)
        @include('seller-lodging::view.'.($walkInId === null ? 'walk-in' : 'end-walk-in'), ['room' => $asked->room])
    @endif

    <div class="rview-toast" role="status" aria-live="polite" wire:ignore
        x-data="{ text: '', failed: false, shown: false, timer: null }"
        x-on:room-view-said.window="
            text = $event.detail.text; failed = $event.detail.failed; shown = true;
            clearTimeout(timer); timer = setTimeout(() => shown = false, failed ? 7000 : 4000);
            setTimeout(() => document.activeElement === document.body && document.getElementById($event.detail.focus)?.focus({ preventScroll: true }), 60);"
        :class="{ 'is-shown': shown, 'is-failed': failed }" x-text="text"></div>

    @include('seller-lodging::view.styles')
</div>

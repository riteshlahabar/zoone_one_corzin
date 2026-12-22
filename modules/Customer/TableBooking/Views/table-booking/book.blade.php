{{-- `/stores/{id}/table`. Expects: $store, $availability, $maxGuests, $minDate, $maxDate, $menu, $foodTotal, $charge --}}
@php use App\TableBooking\TableBookingSettings; @endphp
<main id="tableBooking" class="wrap">
    <div class="breadcrumb">
        <a href="{{ route('customer.home') }}" wire:navigate>Home</a> &nbsp;&rsaquo;&nbsp;
        <a href="{{ route('customer.store', ['id' => $store->id]) }}" wire:navigate>{{ $store->store_name }}</a> &nbsp;&rsaquo;&nbsp;
        <b>Book a table</b>
    </div>
    <h1>Book a table at {{ $store->store_name }}</h1>
    <p class="lead">{{ $store->address_line }}, {{ $store->city }} {{ $store->pincode }}</p>

    <div class="columns">
        <form class="panel" wire:submit="book" novalidate>
            <div class="field" data-field="order">
                <span class="fieldname" id="orderLabel">What would you like? <span class="req">*</span></span>
                <div class="choice" role="radiogroup" aria-labelledby="orderLabel">
                    <label><input type="radio" name="order" value="table" wire:model.live="order"> Table only</label>
                    <label><input type="radio" name="order" value="food" wire:model.live="order"> Table + order food now</label>
                </div>
                @error('order')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            @if ($order === 'food')
                @include('customer::table-booking.dishes')
            @endif
            <div class="field" data-field="guests">
                <label for="guests">Number of guests <span class="req">*</span></label>
                <input type="number" id="guests" min="1" max="{{ $maxGuests }}" step="1" inputmode="numeric" wire:model.live.debounce.400ms="guests">
                @error('guests')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            @include('customer::table-booking.time-picker', ['phone' => $store->phone])
            {{-- A guest signs in on Book; the name and mobile then come from the account. --}}
            @auth
            <div class="pair">
                <div class="field" data-field="contactName">
                    <label for="contactName">Name <span class="req">*</span></label>
                    <input type="text" id="contactName" maxlength="80" autocomplete="name" wire:model="contactName">
                    @error('contactName')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field" data-field="contactPhone">
                    <label for="contactPhone">Mobile number <span class="req">*</span></label>
                    <input type="tel" id="contactPhone" maxlength="10" inputmode="numeric" autocomplete="tel-national" wire:model="contactPhone">
                    @error('contactPhone')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            </div>
            <div class="field" data-field="note">
                <label for="note">Note for the restaurant</label>
                <textarea id="note" rows="3" maxlength="300" placeholder="Birthday, high chair, window seat…" wire:model="note"></textarea>
                @error('note')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            @endauth
            <div class="field" data-field="payment">
                <p class="topay" data-table-to-pay>
                    @if ($order === 'food')
                        No table charge. Food total <b>{{ $foodTotal->format() }}</b>, paid online now.
                    @elseif ($charge === null)
                        Choose a time to see the table's booking charge.
                    @elseif ($charge->isZero())
                        This table is free to book. You order your food at the restaurant.
                    @else
                        Table booking charge <b>{{ $charge->format() }}</b>, paid online now.
                    @endif
                </p>
                @error('payment')<span class="field-error" role="alert">{{ $message }}</span>@enderror
            </div>
            <button type="submit" class="btn primary full" wire:loading.attr="disabled" wire:target="book">
                {{ $order === 'food' || ($charge !== null && ! $charge->isZero()) ? 'Continue to payment' : 'Send request' }}
            </button>
        </form>

        <aside>
            <div class="panel">
                <h2>Good to know</h2>
                <ul class="tips">
                    <li>Pick a date to see the times with a table free. Full times are not shown.</li>
                    <li>The restaurant accepts each booking itself. Your table is held until it answers.</li>
                    <li>Anything to pay is paid online within 30 minutes, or the booking is cancelled. A rejected or cancelled booking is refunded.</li>
                    <li>You can cancel or change the time until {{ TableBookingSettings::cutoffLabel() }} before.</li>
                </ul>
            </div>
        </aside>
    </div>
</main>

@push('styles')
    <style>@include('customer::table-booking.css')</style>
@endpush

{{-- Table only / Table + order food now: only what the restaurant ticked for
     the chosen time (before one is chosen, for the date). One option is no
     choice: it is shown and applies. Expects: $offered, $time --}}
@php use App\TableBooking\TableSlotOptions; @endphp
<div class="field" data-field="order">
    @if (count($offered) > 1)
        <span class="fieldname" id="orderLabel">What would you like? <span class="req">*</span></span>
        <div class="choice" role="radiogroup" aria-labelledby="orderLabel">
            @foreach ($offered as $option)
                <label><input type="radio" name="order" value="{{ $option }}" wire:model.live="order"> {{ TableSlotOptions::LABELS[$option] }}</label>
            @endforeach
        </div>
    @else
        <span class="fieldname">Your booking</span>
        <p class="only" data-only-option="{{ $offered[0] }}">{{ TableSlotOptions::LABELS[$offered[0]] }}</p>
        <p class="onlynote">The restaurant offers only this {{ $time === '' ? 'on this date' : 'at this time' }}.</p>
    @endif
    @error('order')<span class="field-error" role="alert">{{ $message }}</span>@enderror
</div>

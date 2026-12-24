{{-- The restaurant's tables at the chosen time. Only one the party can have is a
     radio button; the others say why not.
     Expects: $chosenTime (null until a time is chosen), $guests, $tableChoices, $chosenTable --}}
@php
    use App\Enums\TableChoiceState;
    use App\Support\IstDate;
@endphp
<div class="field" data-field="table">
    <span class="fieldname" id="tableLabel">Table <span class="req">*</span></span>
    {{-- Above the tables: on a phone they are longer than the screen. --}}
    @error('table')<span class="field-error" role="alert">{{ $message }}</span>@enderror
    @if ($chosenTime === null)
        <p class="notice">Choose a time to see the tables.</p>
    @else
        <p class="slotline">{{ IstDate::time($chosenTime['start']) }} to {{ IstDate::time($chosenTime['end']) }}, for {{ (int) $guests }} {{ (int) $guests === 1 ? 'guest' : 'guests' }}. Tap an available table to select it.</p>
        <div class="tablegrid" role="radiogroup" aria-labelledby="tableLabel" aria-required="true" wire:loading.class="busy" wire:target="date,guests,pickTime">
            @foreach ($tableChoices as $choice)
                @php($id = $choice->table->id)
                @if ($choice->state === TableChoiceState::Available)
                    <label wire:key="table-{{ $id }}" @class(['tcard', 'is-picked' => $chosenTable?->id === $id])>
                        <input type="radio" name="table" value="{{ $id }}" wire:model.live="table"
                            aria-label="{{ $choice->table->title() }}, {{ $choice->table->seats }} {{ $choice->table->seats === 1 ? 'seat' : 'seats' }}, {{ $choice->table->area->label() }}, available">
                        @include('customer::table-booking.table-card', ['look' => $chosenTable?->id === $id ? 'picked' : 'free'])
                    </label>
                @else
                    <div wire:key="table-{{ $id }}" class="tcard">
                        @include('customer::table-booking.table-card', ['look' => match ($choice->state) {
                            TableChoiceState::Booked => 'booked', TableChoiceState::Closed => 'closed', default => 'small',
                        }])
                    </div>
                @endif
            @endforeach
        </div>
    @endif
    @if ($chosenTable !== null)
        <p class="hint" role="status">Your table: {{ $chosenTable->name }}, {{ IstDate::time($chosenTime['start']) }} to {{ IstDate::time($chosenTime['end']) }}.</p>
    @endif
</div>

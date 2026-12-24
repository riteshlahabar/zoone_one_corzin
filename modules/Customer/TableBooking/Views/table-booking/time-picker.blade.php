{{-- Date, then the free times as buttons. Expects: $availability, $minDate, $maxDate, $phone;
     $picksTable when the tables follow, which then say the time themselves. --}}
<div class="field" data-field="date">
    <label for="date">Date <span class="req">*</span></label>
    <input type="date" id="date" min="{{ $minDate }}" max="{{ $maxDate }}" wire:model.live="date">
    @error('date')<span class="field-error">{{ $message }}</span>@enderror
</div>
<div class="field" data-field="time">
    <span class="fieldname" id="timeLabel">Time <span class="req">*</span></span>
    <div class="times" role="group" aria-labelledby="timeLabel" wire:loading.class="busy" wire:target="date,guests">
        @if ($availability === null)
            <p class="notice">Choose a date and the number of guests to see the free times.</p>
        @elseif ($availability->notice !== null)
            <p class="notice" role="status">{{ $availability->notice }}@if ($availability->callRestaurant && filled($phone)) <a href="tel:{{ $phone }}">{{ $phone }}</a>@endif</p>
        @else
            @foreach ($availability->times as $value => $slot)
                <button type="button" class="time @if ($time === $value) selected @endif" wire:key="time-{{ $value }}"
                    aria-pressed="{{ $time === $value ? 'true' : 'false' }}" wire:click="pickTime('{{ $value }}')">{{ \App\Support\IstDate::time($slot['start']) }}</button>
            @endforeach
        @endif
    </div>
    @if (! ($picksTable ?? false) && $availability?->notice === null && isset($availability->times[$time]))
        <p class="hint" role="status">Your table: {{ \App\Support\IstDate::time($availability->times[$time]['start']) }} to {{ \App\Support\IstDate::time($availability->times[$time]['end']) }}.</p>
    @endif
    @error('time')<span class="field-error">{{ $message }}</span>@enderror
</div>

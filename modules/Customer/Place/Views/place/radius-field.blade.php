{{-- The distance select of both /places lists; nothing to choose while distance cannot be measured. Expects: $measured, $radii --}}
@if ($measured)
    <div class="field" data-field="withinKm">
        <label class="sr-only" for="placeRadius">Distance</label>
        <select id="placeRadius" wire:model.live="withinKm">
            @foreach ($radii as $km)
                <option value="{{ $km }}">Within {{ $km }} km</option>
            @endforeach
        </select>
        @error('withinKm')
            <span class="field-error">{{ $message }}</span>
        @enderror
    </div>
@endif

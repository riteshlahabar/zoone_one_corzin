{{--
    The header's location box — `customer::shell.location-picker`.

    The button is the design's own `.locbtn` from
    `zoone_one_homepage_logo_slider.html` line 172, unchanged. What the design
    does NOT have is a panel: its `chooseLocation()` opened a JavaScript
    prompt() and rewrote the label. So the dropdown below is built from the
    chrome the header already owns — the `.mega` popover's shape and the
    design's own tokens — and declares no token of its own.

    `#locationText` keeps its id so the design's own CSS rules still apply.
--}}
<div class="locwrap">
    <button type="button" class="locbtn" wire:click="toggle" aria-haspopup="true"
        aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="locpanel">
        <span class="locicon" aria-hidden="true">&#8982;</span>
        <span class="loccopy">
            <small>YOUR LOCATION</small>
            <strong id="locationText" title="{{ $label ?? 'Select location' }}">{{ $label ?? 'Select location' }}</strong>
        </span>
        {{-- The design's chevron was U+2304, which DM Sans does not carry: the
             fallback glyph rendered tiny and high. Same SVG as the Categories caret. --}}
        <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m6 9 6 6 6-6" />
        </svg>
    </button>

    <div class="locpanel @if ($open) open @endif" id="locpanel" @if (! $open) hidden @endif>
        <button type="button" class="btn light locgps" onclick="zoUseMyLocation(this)">
            &#8982; Use my current location
        </button>

        <div class="field" data-field="pincode">
            <label for="loc-pin">Your pincode<span class="req">*</span></label>
            <input id="loc-pin" type="text" inputmode="numeric" maxlength="6"
                autocomplete="postal-code" placeholder="411001"
                wire:model.live.debounce.400ms="pincode"
                wire:keydown.enter.prevent="apply">
            @error('pincode')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        @if ($suggestions !== [])
            <ul class="locsuggest">
                @foreach ($suggestions as $suggestion)
                    <li>
                        <button type="button" wire:click="choose('{{ $suggestion['pincode'] }}')">
                            <strong>{{ $suggestion['pincode'] }}</strong>
                            <small>{{ $suggestion['label'] }}</small>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif

        <p class="lochint">
            We show the shops and services that deliver to your pincode. Nearby Places shows others around you too.
        </p>

        <div class="locactions">
            <button type="button" class="btn primary" wire:click="apply"
                wire:loading.attr="disabled">Use this location</button>

            @if ($label !== null)
                <button type="button" class="btn light" wire:click="clear">Show everywhere</button>
            @endif
        </div>
    </div>
</div>

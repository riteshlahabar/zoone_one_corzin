{{-- The save button of a petrol pump or trader. Expects: $saved, $label, $savedLabel, $class --}}
<button type="button" class="{{ $class }} @if ($saved) is-saved @endif" wire:click="toggle" wire:loading.attr="disabled"
    aria-pressed="{{ $saved ? 'true' : 'false' }}" @if ($label === '') aria-label="{{ $saved ? 'Remove favourite' : 'Save' }}" @endif><span aria-hidden="true">{{ $saved ? '♥' : '♡' }}</span>@if ($label !== '') {{ $saved ? $savedLabel : $label }}@endif</button>

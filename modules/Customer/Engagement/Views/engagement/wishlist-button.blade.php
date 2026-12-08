{{-- The item page's wishlist heart. Expects: $saved --}}
<div class="savebtnwrap">
    <button type="button" class="btn light savebtn @if ($saved) is-saved @endif" wire:click="toggle"
        wire:loading.attr="disabled" aria-pressed="{{ $saved ? 'true' : 'false' }}">
        <span aria-hidden="true">{{ $saved ? '♥' : '♡' }}</span>
        {{ $saved ? 'Saved to wishlist' : 'Save to wishlist' }}
    </button>
    <style>
        .savebtn{display:inline-flex;align-items:center;gap:7px}
        .savebtn.is-saved{color:var(--red);border-color:var(--red)}
    </style>
</div>

{{-- Shown once a slot is ticked. The ticks stay in the browser until a request
     sends them, so ticking is instant. --}}
<div class="mb-3" x-data x-show="$wire.ticked.length > 0" x-cloak>
    <button type="button" class="btn btn-danger btn-sm" wire:click="askDeleteTicked" wire:loading.attr="disabled" wire:target="askDeleteTicked">
        <i class="fa-solid fa-trash" aria-hidden="true"></i> <span x-text="'Delete selected (' + $wire.ticked.length + ')'"></span>
    </button>
</div>

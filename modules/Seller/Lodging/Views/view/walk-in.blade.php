{{-- How many nights the walk-in guests stay, once. Drawn by Livewire, not
     Bootstrap JS, so it survives the poll. Expects $room (LodgingRoom), $night (LodgingNight). --}}
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="walk-in-title"
    style="background: rgba(0, 0, 0, .5);" wire:key="walk-in-window-{{ $room->id }}" wire:keydown.escape="closeWalkIn" x-data x-init="$el.querySelector('#walk-in-nights').select()">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" wire:submit="addWalkIn" novalidate>
            <div class="modal-header">
                <h5 class="modal-title text-break" id="walk-in-title">Walk-in guest, {{ $room->title() }}</h5>
                <button type="button" class="btn-close" aria-label="Close" wire:click="closeWalkIn"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3">From {{ $night->night->format('l') }}, {{ \App\Support\IstDate::date($night->night) }}.</p>
                <div data-crud-field="walkIn">
                    @error('walkIn')<div class="alert alert-light-danger mb-3" role="alert">{{ $message }}</div>@enderror
                </div>
                <div data-crud-field="nights">
                    <label class="form-label" for="walk-in-nights">Number of nights <span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">required</span></label>
                    <input type="number" id="walk-in-nights" min="1" max="{{ \App\Lodging\Stay::MAX_NIGHTS }}" step="1" inputmode="numeric"
                        class="form-control @error('nights') is-invalid @enderror" wire:model="nights">
                    @error('nights')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" wire:click="closeWalkIn">Cancel</button>
                <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="addWalkIn">Save walk-in</button>
            </div>
        </form>
    </div>
</div>

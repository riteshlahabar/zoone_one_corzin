{{-- The walk-in guests left early. Expects $room (LodgingRoom), $asked (RoomNight), $today. --}}
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="end-walk-in-title"
    style="background: rgba(0, 0, 0, .5);" wire:key="end-window-{{ $room->id }}" wire:keydown.escape="closeWalkIn" x-data x-init="$el.querySelector('[type=submit]').focus()">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form class="modal-content" wire:submit="endWalkIn">
            <div class="modal-header">
                <h5 class="modal-title text-break" id="end-walk-in-title">End the walk-in, {{ $room->title() }}?</h5>
                <button type="button" class="btn-close" aria-label="Close" wire:click="closeWalkIn"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">
                    @if ($asked->walkIn !== null)
                        The room is free again from the night of {{ \App\Support\IstDate::date($asked->walkIn->check_in->max($today)) }}.
                    @else
                        This walk-in is already over.
                    @endif
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" wire:click="closeWalkIn">Cancel</button>
                <button type="submit" class="btn btn-danger" wire:loading.attr="disabled" wire:target="endWalkIn">End walk-in</button>
            </div>
        </form>
    </div>
</div>

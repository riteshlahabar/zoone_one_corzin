{{-- "Add your first offer" (AddOfferPopup), in the look of the publish popup.
     Empty until it opens. Drawn by Livewire, not Bootstrap JS, so it survives
     re-renders. Expects: $due, $open, $storeName. --}}
<div>
    @if ($due)
        {{-- After the page has settled, and only if the seller is not in another dialog or typing. --}}
        <span hidden data-offer-due x-data x-init="setTimeout(() => {
            const busy = [...document.querySelectorAll('.modal.show, [aria-modal=true], dialog[open]')].some((el) => el.getClientRects().length > 0);
            if ($el.isConnected && ! busy && ! /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName)) $wire.showDue();
        }, 600)"></span>
    @endif

    @if ($open)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="offer-popup-title"
            style="background: rgba(0, 0, 0, .5);" data-offer-popup x-data x-trap="true" x-on:keydown.escape.window="$wire.later()">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content" tabindex="-1" autofocus>
                    <div class="modal-header">
                        <h5 class="modal-title text-break" id="offer-popup-title">Add your first offer for {{ $storeName }}</h5>
                        <button type="button" class="btn-close" aria-label="Close" wire:click="later"></button>
                    </div>

                    <div class="modal-body">
                        <p class="mb-0">Offers bring more customers to your shop. Add one in a minute.</p>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-action btn-light" wire:click="later">Later</button>
                        <button type="button" class="btn btn-action btn-primary" wire:click="addOffer" wire:loading.attr="disabled" wire:target="addOffer">Add offer</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

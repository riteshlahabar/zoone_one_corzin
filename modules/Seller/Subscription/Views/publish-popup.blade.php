{{-- "Now publish your store" (PublishStorePopup). Empty until it opens. Drawn by
     Livewire, not Bootstrap JS, so it survives re-renders. Expects: $store (null
     while closed), $step (?array: what is missing), $published, $due, $result,
     $refusal. --}}
@php
    use App\Enums\StorePublishCondition;

    $title = match (true) {
        $published => 'Your store is published',
        $result !== null => 'Your store is sent for approval',
        in_array($step['condition'] ?? null, [StorePublishCondition::Subscription, StorePublishCondition::Status], true) => 'Publish your store',
        default => 'Your plan is active! Now publish your store',
    };
    $notice = $refusal ?? $step['message'] ?? null;
@endphp
<div>
    @if ($due)
        {{-- After the page has settled, and only if the seller is not in another dialog or typing. --}}
        <span hidden data-publish-due x-data x-init="setTimeout(() => {
            const busy = [...document.querySelectorAll('.modal.show, [aria-modal=true], dialog[open]')].some((el) => el.getClientRects().length > 0);
            if ($el.isConnected && ! busy && ! /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName)) $wire.showDue();
        }, 600)"></span>
    @endif

    @if ($store)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="publish-popup-title"
            style="background: rgba(0, 0, 0, .5);" data-publish-popup x-data x-trap="true" x-on:keydown.escape.window="$wire.later()">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content" tabindex="-1" autofocus>
                    <div class="modal-header">
                        <h5 class="modal-title" id="publish-popup-title">{{ $title }}</h5>
                        <button type="button" class="btn-close" aria-label="Close" wire:click="later"></button>
                    </div>

                    <div class="modal-body text-break">
                        @if ($result !== null)
                            <p class="mb-0" role="status" tabindex="-1" style="outline: 0;" x-init="$el.focus()" data-publish-result="{{ $result }}">
                                @if ($published)
                                    <b>{{ $store->store_name }}</b> is published and visible to customers.
                                @else
                                    <b>{{ $store->store_name }}</b> is sent to ZooneOne for approval. Customers will see it once it is approved.
                                @endif
                            </p>
                        @else
                            <p>Customers cannot see <b>{{ $store->store_name }}</b> yet. They will see it only after it is published.</p>

                            @if (filled($store->publish_reject_reason))
                                <div class="alert alert-light-danger" role="note" data-publish-rejected>
                                    <b class="d-block">ZooneOne did not approve this store</b> Reason: {{ $store->publish_reject_reason }}<br>Correct it, then publish again.
                                </div>
                            @endif

                            @if ($notice !== null)
                                {{-- The panel gives every alert a page gap below; in the popup it is the last line. --}}
                                <div class="alert alert-light-{{ $refusal === null ? 'info' : 'danger' }}" style="margin-bottom: 0 !important;" role="{{ $refusal === null ? 'note' : 'alert' }}" data-publish-step>{{ $notice }}</div>
                            @elseif (! $store->isApprovedToPublish())
                                <p class="f-light mb-0">ZooneOne approves a new store before customers see it.</p>
                            @endif
                        @endif
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-action btn-light" wire:click="later">{{ $result === null ? 'Later' : 'Close' }}</button>
                        @if ($result === null && $step === null)
                            <button type="button" class="btn btn-action btn-success" wire:click="publish" wire:loading.attr="disabled" wire:target="publish">
                                <span class="spinner-border" aria-hidden="true" wire:loading wire:target="publish"></span>
                                Publish Store
                            </button>
                        @elseif ($step['button'] ?? null)
                            <button type="button" class="btn btn-action btn-primary" wire:click="openStep" wire:loading.attr="disabled" wire:target="openStep">{{ $step['button'] }}</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

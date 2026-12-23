{{-- The seller asked to publish this store (DecidesPublishRequest). Expects: $seller, waiting. --}}
<div class="card" data-publish-request>
    <div class="card-header pb-0">
        <h5 class="mb-0">Publish request</h5>
        <p class="f-light mb-0">Sent {{ \App\Support\IstDate::dateTime($seller->publish_requested_at) }}. Customers see the store once you approve it.</p>
    </div>
    <div class="card-body">
        @if (! $rejectingPublish)
            <div class="d-grid gap-2">
                <button type="button" class="btn btn-success" wire:click="approvePublish" wire:loading.attr="disabled">Approve and publish</button>
                <button type="button" class="btn btn-outline-danger" wire:click="askRejectPublish" wire:loading.attr="disabled">Reject publishing with a reason</button>
            </div>
        @else
            <form wire:submit="rejectPublish" novalidate data-crud-field="publishReason">
                <label class="form-label" for="field-publishReason">
                    Reason <span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">required</span>
                </label>
                <textarea id="field-publishReason" rows="4" class="form-control @error('publishReason') is-invalid @enderror"
                    wire:model="publishReason" placeholder="The seller is shown exactly this text."></textarea>
                @error('publishReason')
                    <div class="d-block invalid-feedback" data-crud-error>{{ $message }}</div>
                @enderror
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button type="submit" class="btn btn-danger" wire:loading.attr="disabled">Reject publishing</button>
                    <button type="button" class="btn btn-light" wire:click="cancelRejectPublish">Cancel</button>
                </div>
            </form>
        @endif
    </div>
</div>

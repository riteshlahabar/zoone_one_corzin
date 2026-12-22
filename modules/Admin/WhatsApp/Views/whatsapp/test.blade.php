{{-- One test message, sent at once. --}}
<div class="card">
    <div class="card-header pb-0">
        <h5 class="mb-1">Test message</h5>
        <p class="f-light f-12 mb-0">Send one message to check the connection. Five per ten minutes.</p>
    </div>

    <form class="card-body" wire:submit="send" novalidate>
        @if ($result !== '')
            <div class="alert alert-light-{{ $resultOk ? 'success' : 'danger' }} py-2" role="status">{{ $result }}</div>
        @endif

        <div class="mb-3" data-crud-field="phone">
            <label class="form-label" for="waTestPhone">Mobile number <span class="text-danger">*</span></label>
            <input id="waTestPhone" type="tel" inputmode="numeric" maxlength="16"
                class="form-control @error('phone') is-invalid @enderror" wire:model="phone"
                placeholder="10-digit mobile number" autocomplete="off">
            @error('phone')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3" data-crud-field="text">
            <label class="form-label" for="waTestMessage">Message <span class="text-danger">*</span></label>
            <textarea id="waTestMessage" rows="3" maxlength="500"
                class="form-control @error('text') is-invalid @enderror" wire:model="text"></textarea>
            @error('text')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="send">Send test</span>
            <span wire:loading wire:target="send">Sending…</span>
        </button>
    </form>
</div>

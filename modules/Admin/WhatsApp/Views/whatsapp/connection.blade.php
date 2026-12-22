{{-- Engine state, the QR to scan, and Refresh / Restart / Log out. Polls only
     while the number is not linked and this card is on screen. --}}
<div class="card" @if ($polls) wire:poll.5s.visible="refreshStatus" @endif>
    <div class="card-header pb-0 d-flex justify-content-between align-items-start gap-2">
        <div>
            <h5 class="mb-1">Connection</h5>
            <p class="f-light f-12 mb-0">The WhatsApp number every message is sent from.</p>
        </div>
        <span class="badge badge-light-{{ $engine->colour() }} text-nowrap">{{ $engine->label() }}</span>
    </div>

    <div class="card-body">
        @if ($notice !== '')
            <div class="alert alert-light-{{ $noticeOk ? 'success' : 'danger' }} py-2" role="status">{{ $notice }}</div>
        @endif

        <p class="mb-2">{{ $engine->hint() }}</p>

        @if ($engine === \App\WhatsApp\Data\EngineState::Connected && $number)
            <p class="mb-3">Linked number: <b>+91 {{ $number }}</b></p>
        @endif

        @if ($qrImage)
            <div class="d-flex flex-wrap gap-3 align-items-start mb-3">
                <img class="wa-qr" src="{{ $qrImage }}" alt="WhatsApp QR code to scan">
                <ol class="mb-0 ps-3 f-14">
                    <li>Open WhatsApp on the business phone.</li>
                    <li>Tap <b>Settings</b> (or ⋮) → <b>Linked devices</b>.</li>
                    <li>Tap <b>Link a device</b> and point the camera at this code.</li>
                    <li>The code changes every few seconds; this page keeps it fresh.</li>
                </ol>
            </div>
        @elseif ($engine->mayShowQr())
            <p class="f-light mb-3">No QR code yet. It appears here as soon as the service has one.</p>
        @endif

        <div class="d-flex flex-wrap gap-2 wa-actions" x-data="{ confirming: false }">
            <button type="button" class="btn btn-outline-primary btn-sm" wire:click="refreshStatus"
                wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="refreshStatus">Refresh</span>
                <span wire:loading wire:target="refreshStatus">Checking…</span>
            </button>

            @if ($engine->isReachable())
                <button type="button" class="btn btn-outline-warning btn-sm" wire:click="restart"
                    wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="restart">Restart</span>
                    <span wire:loading wire:target="restart">Restarting…</span>
                </button>

                <button type="button" class="btn btn-outline-danger btn-sm" x-show="! confirming"
                    x-on:click="confirming = true">Log out</button>

                <div class="w-100 border border-danger rounded p-2" x-show="confirming" x-cloak>
                    <p class="mb-2 f-14">
                        Log out unlinks this WhatsApp number. No message goes out until a phone scans a new
                        QR code. Log out now?
                    </p>
                    <button type="button" class="btn btn-danger btn-sm" wire:click="logout"
                        x-on:click="confirming = false" wire:loading.attr="disabled">Yes, log out</button>
                    <button type="button" class="btn btn-light btn-sm" x-on:click="confirming = false">Cancel</button>
                </div>
            @endif
        </div>

        <div wire:loading wire:target="logout" class="f-light f-12 mt-2">Logging out — this can take up to 20 seconds…</div>
    </div>
</div>

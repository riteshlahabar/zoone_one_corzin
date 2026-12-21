{{-- Read-only. Downloads are plain links, not wire:navigate: they answer with a file. --}}
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-xl-7 col-lg-9">
            @if ($notLive)
                <div class="alert alert-light-warning" role="status" data-shop-qr-not-live>
                    <strong>Customers cannot open this code yet.</strong> {{ $notLive }}
                    You can print it now: the same code starts working once your store is live.
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-1">Shop QR Code</h5>
                    <span class="f-light f-12">Print it and stick it in your shop. Customers scan it with their
                        phone camera or Google Lens and your store page opens.</span>
                </div>
                <div class="card-body text-center">
                    <h4 class="mb-3 text-break">{{ $storeName }}</h4>
                    <img src="{{ $qr }}" alt="QR code for {{ $storeName }}" width="380" height="380"
                        class="img-fluid border rounded bg-white" data-shop-qr>

                    <div class="input-group mt-4" x-data="{ copied: false }">
                        <input type="text" class="form-control" readonly value="{{ $url }}" x-ref="link"
                            aria-label="Link to your store" x-on:focus="$el.select()">
                        <button type="button" class="btn btn-outline-primary" aria-live="polite"
                            x-on:click="$refs.link.select();
                                (navigator.clipboard ? navigator.clipboard.writeText($refs.link.value) : Promise.reject())
                                    .catch(() => { if (! document.execCommand('copy')) throw new Error('copy') })
                                    .then(() => { copied = true; setTimeout(() => copied = false, 2000) })
                                    .catch(() => {})"
                            x-text="copied ? 'Copied' : 'Copy link'">Copy link</button>
                    </div>

                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
                        <a class="btn btn-primary" href="{{ route('seller.shop-qr.pdf') }}">Download PDF</a>
                        <a class="btn btn-outline-primary" href="{{ route('seller.shop-qr.png') }}">Download PNG</a>
                    </div>
                </div>
                @if ($hasOtherStores)
                    <div class="card-footer f-12 f-light">
                        Each store has its own code. To get another store's, press Edit or Manage Listings on it in
                        <a class="f-12" href="{{ route('seller.stores.index') }}">All Stores</a>, then come back here.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

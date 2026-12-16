{{--
    The design's claim card, as the online flow: the code with Copy, then
    Shop now (store page with ?coupon=CODE) and/or Book now (one of the
    store's bookable services; the code waits for its booking review).

    Expects: $offer, $store, $services
--}}
@php($P = \Modules\Customer\Offer\Support\OfferPresenter::class)
<aside>
    <div class="panel claim-card">
        <h3>Ready to use this deal?</h3>
        <p>No sign-up form and no claim step — the store's code works online.</p>

        <div class="coupon">
            <small>YOUR OFFER CODE</small>
            <strong id="offerCode">{{ $offer->code }}</strong>
            <button type="button" class="copy" data-code="{{ $offer->code }}"
                onclick="copyOfferCode(this.dataset.code)">Copy code</button>
        </div>

        <div class="validity">&#9203; &nbsp;<b>Valid until {{ $P::validUntil($offer) }}</b><br>
            <span>{{ $P::summary($offer) }}</span></div>

        @if ($P::forProducts($offer))
            <a class="claim-btn" href="{{ route('customer.store', ['id' => $store->id, 'coupon' => $offer->code]) }}">Shop now &#8599;</a>
        @endif

        @if ($P::forServices($offer))
            @if ($services !== [])
                <div class="book">
                    <b>Book now</b>
                    @foreach ($services as $serviceId => $serviceName)
                        <button type="button" class="book-btn" wire:click="bookService({{ (int) $serviceId }})">
                            {{ $serviceName }} &#8599;
                        </button>
                    @endforeach
                </div>
            @else
                <p class="claim-note">{{ $store->store_name }} has no bookable services right now.</p>
            @endif
        @endif

        <div class="steps">
            <div class="step"><span class="step-num">1</span><div><b>Shop or book online</b>
                <small>The code is saved for {{ $store->store_name }}.</small></div></div>
            <div class="step"><span class="step-num">2</span><div><b>Code applied for you</b>
                <small>On the cart or the booking review, checked against the offer's rules.</small></div></div>
            <div class="step"><span class="step-num">3</span><div><b>Pay the lower total</b>
                <small>The saving is shown before you pay.</small></div></div>
        </div>

        <div class="trust"><span aria-hidden="true">&#128737;</span><small><b>Store-funded offer</b><br>
            Set by {{ $store->store_name }}, a verified {{ \App\Support\BusinessName::current() }} store.</small></div>
    </div>
</aside>

@script
    <script>
        window.copyOfferCode = function (code) {
            const done = () => window.notify ? notify('Code ' + code + ' copied.') : null;
            if (navigator.clipboard) {
                navigator.clipboard.writeText(code).then(done).catch(() => window.notify && notify('Your code: ' + code));
            } else if (window.notify) {
                notify('Your code: ' + code);
            }
        };
    </script>
@endscript

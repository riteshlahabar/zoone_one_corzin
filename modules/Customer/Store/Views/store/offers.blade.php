{{--
    "Offers at this shop" on /stores/{id}. With no live offer only the empty
    root element Livewire needs is left. Styles: customer::store.offers-css.
    The title's link covers the whole card; the code and Apply lie above it.

    Expects: $store, $offers, $total, $chosen, $cartCoupon, $blockedBy
--}}
@php($P = \Modules\Customer\Offer\Support\OfferPresenter::class)
<div>
    @if ($total > 0)
        <section class="shopoffers" aria-labelledby="shopOffersTitle">
            <div class="offershead">
                <h3 id="shopOffersTitle">Offers at this shop</h3>
                @if ($total > \Modules\Customer\Store\Livewire\StoreOffers::SHOWN)
                    <button type="button" class="offersmore" wire:click="toggleAll">
                        {{ $showAll ? 'Show fewer' : 'See all '.$total.' offers' }}
                    </button>
                @endif
            </div>

            <div class="offerrow">
                @foreach ($offers as $offer)
                    @php($inCart = $cartCoupon?->id === $offer->id)
                    @php($isChosen = $chosen?->id === $offer->id)
                    <article class="shopoffer {{ $isChosen || $inCart ? 'chosen' : '' }}" wire:key="offer-{{ $offer->id }}">
                        <img src="{{ $P::cardImage($offer, $store) }}" alt="" loading="lazy">
                        <div class="offertext">
                            <span class="offerbadge">{{ $P::badge($offer) }}</span>
                            <h4><a class="offerlink" href="{{ route('customer.offer', $offer->id) }}" wire:navigate>{{ $offer->title }}</a></h4>
                            <p>{{ $P::summary($offer, $store) }} {{ $P::appliesTo($offer, $store) }}.</p>
                            <p>Valid until <b>{{ $P::validUntil($offer) }}</b></p>
                        </div>
                        <div class="offerfoot">
                            <button type="button" class="offercode" data-code="{{ $offer->code }}"
                                onclick="copyOfferCode(this.dataset.code)" aria-label="Copy code {{ $offer->code }}">
                                <b>{{ $offer->code }}</b> Copy
                            </button>
                            @if ($inCart)
                                <span class="offerapply done">&check; In your cart</span>
                            @elseif ($isChosen)
                                <span class="offerapply done">&check; Chosen</span>
                            @else
                                <button type="button" class="offerapply" wire:click="apply({{ (int) $offer->id }})"
                                    wire:loading.attr="disabled" aria-label="Apply offer {{ $offer->code }}">Apply offer</button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Always present, so a screen reader hears the text when it changes. --}}
            <p class="offernote" role="status">
                @if ($errors->has('offer'))
                    <span class="gone">{{ $errors->first('offer') }}</span>
                @elseif ($blockedBy !== null)
                    <span>Your cart here already uses <b>{{ $blockedBy->code }}</b>. To switch, remove it in your
                        cart or at checkout, then apply <b>{{ $chosen->code }}</b> there.</span>
                @elseif ($chosen !== null)
                    <span><b>{{ $chosen->code }}</b> will be applied {{ $P::appliedWhere($chosen, $store) }}.</span>
                @endif
            </p>

            @include('customer::offer.copy-code-script')
        </section>
    @endif
</div>

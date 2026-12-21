{{--
    One store's basket. A cart is always one store, so this card is also the
    unit a checkout and an order are made of.

    $cart   — App\Models\Cart (the row; needed for its id)
    $priced — App\Pricing\Data\PricedCart (every figure on the card)
    $ready  — whether this basket may go to checkout
--}}
<div class="vendor">
    <div class="vendorhead">
        {{-- Neutral placeholder: stores carry no logo column. --}}
        <img class="vendorlogo" src="{{ asset('assets/customer/placeholder.svg') }}" alt=""
            aria-hidden="true">
        <div>
            <div class="vendorname">
                @if (Route::has('customer.store'))
                    <a
                        href="{{ route('customer.store', ['id' => $cart->seller_id]) }}">{{ $priced->seller->store_name }}</a>
                @else
                    {{ $priced->seller->store_name }}
                @endif
                @if ($priced->seller->status->canTrade())
                    <span class="verified">&check; VERIFIED</span>
                @endif
            </div>
            <div class="vendorloc">
                {{ $priced->seller->city }}
                @if ($priced->seller->category !== null)
                    &middot; {{ $priced->seller->category->name }}
                @endif
            </div>
        </div>
        <span class="delivery">
            {{ $priced->deliveryType->label() }}
            &middot;
            {{ $priced->deliveryFee->isZero() ? 'No fee' : $priced->deliveryFee->format() }}
        </span>
    </div>

    @foreach ($priced->lines as $line)
        @include('customer::cart.line', ['line' => $line])
    @endforeach

    @include('customer::shell.coupon-box')

    @php($discount = $coupon?->discount ?? \App\Support\Money::zero())
    <div class="vendorfoot">
        <span>
            @unless ($discount->isZero())
                Coupon <b class="discount">&minus; {{ $discount->format() }}</b> &middot;
            @endunless
            Basket total <b>{{ $priced->grandTotal->subtract($discount)->format() }}</b>
        </span>
        <button type="button" class="actionlink" wire:click="clearBasket({{ $cart->id }})"
            wire:confirm="Empty your {{ $priced->seller->store_name }} basket?">Clear basket</button>
    </div>

    @unless ($priced->meetsMinimum())
        <p class="notice warn">
            Add {{ $priced->shortfall()->format() }} more from {{ $priced->seller->store_name }}
            to meet the minimum order requirement.
        </p>
    @endunless

    @if ($priced->hasUnavailableLines())
        <p class="notice bad">
            Remove the unavailable items above before you check out. They are
            already left out of every total.
        </p>
    @endif

    @unless ($ready)
        <p class="sr-only">This basket cannot be checked out yet.</p>
    @endunless
</div>

{{--
    One store's basket. A cart is always one store, so this card is also the
    unit a checkout and an order are made of — its ticked lines only.

    $cart   — App\Models\Cart (the row; needed for its id)
    $priced — App\Pricing\Data\PricedCart (every figure on the card)
    $ready  — whether this basket may go to checkout
    $takesTables — a restaurant taking table bookings: "Book a table" with these dishes
--}}
@php($tickedCount = count($priced->selectedLines()))
@php($pickState = $tickedCount === 0 ? 'none' : ($tickedCount === count($priced->lines) ? 'all' : 'some'))
<div @class(['vendor', 'unpicked' => $priced->isEmpty()]) wire:key="basket-{{ $cart->id }}">
    <div class="vendorhead">
        {{-- "Select all" for this store. Re-keyed on every state so the mixed
             (indeterminate) look, which only script can set, is redrawn. --}}
        <label class="pick" title="Select all from {{ $priced->seller->store_name }}">
            <input type="checkbox" wire:key="pick-basket-{{ $cart->id }}-{{ $pickState }}"
                @checked($pickState === 'all')
                @if ($pickState === 'some') x-init="$el.indeterminate = true" aria-checked="mixed" @endif
                wire:click="pickBasket({{ $cart->id }}, $event.target.checked)"
                aria-label="Select all products from {{ $priced->seller->store_name }}">
        </label>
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
            {{ \App\Support\DeliveryText::forStore($priced->seller) }}
        </span>
    </div>

    @foreach ($priced->lines as $line)
        @include('customer::cart.line', ['line' => $line])
    @endforeach

    @if ($priced->isEmpty())
        <p class="notice info">
            Nothing ticked from {{ $priced->seller->store_name }}, so it is left out of this
            checkout. These products stay in your cart for later.
        </p>
    @else
        @include('customer::shell.coupon-box')
    @endif

    @php($discount = $coupon?->discount ?? \App\Support\Money::zero())
    <div class="vendorfoot">
        <span>
            @unless ($discount->isZero())
                Coupon <b class="discount">&minus; {{ $discount->format() }}</b> &middot;
            @endunless
            Basket total <b>{{ $priced->grandTotal->subtract($discount)->format() }}</b>
            @if ($tickedCount > 0 && $tickedCount < count($priced->lines))
                &middot; {{ $tickedCount }} of {{ count($priced->lines) }} products ticked
            @endif
        </span>
        @if (($takesTables ?? false) && $tickedCount > 0)
            {{-- Order these dishes with a table: paid online when booked; they leave the basket once paid. --}}
            <a class="tablelink" href="{{ route('customer.table.book', ['id' => $cart->seller_id, 'food' => 'cart']) }}" data-book-table>Book a table</a>
        @endif
        <button type="button" class="actionlink" wire:click="clearBasket({{ $cart->id }})"
            wire:confirm="Empty your {{ $priced->seller->store_name }} basket?">Clear basket</button>
    </div>

    @unless ($priced->isEmpty() || $priced->meetsMinimum())
        <p class="notice warn">
            Your ticked products from {{ $priced->seller->store_name }} come to
            {{ $priced->itemsTotal->format() }}. Tick or add {{ $priced->shortfall()->format() }} more
            to meet the minimum order of {{ $priced->minOrder->format() }}.
        </p>
    @endunless

    @if ($priced->hasUnavailableLines())
        <p class="notice bad">
            Untick or remove the unavailable items above before you check out. They are
            already left out of every total.
        </p>
    @endif

    @unless ($ready || $priced->isEmpty())
        <p class="sr-only">This basket cannot be checked out yet.</p>
    @endunless
</div>

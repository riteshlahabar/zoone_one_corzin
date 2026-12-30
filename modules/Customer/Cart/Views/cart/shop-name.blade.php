{{--
    The shop at the head of a card on /cart: its name, whether it is verified,
    its city and category. Used by a basket and by the services of a shop.

    $seller — App\Models\Seller
--}}
{{-- Neutral placeholder: stores carry no logo column. --}}
<img class="vendorlogo" src="{{ asset('assets/customer/placeholder.svg') }}" alt=""
    aria-hidden="true">
<div>
    <div class="vendorname">
        @if (Route::has('customer.store'))
            <a
                href="{{ route('customer.store', ['id' => $seller->id]) }}">{{ $seller->store_name }}</a>
        @else
            {{ $seller->store_name }}
        @endif
        @if ($seller->status->canTrade())
            <span class="verified">&check; VERIFIED</span>
        @endif
    </div>
    <div class="vendorloc">
        {{ $seller->city }}
        @if ($seller->category !== null)
            &middot; {{ $seller->category->name }}
        @endif
    </div>
</div>
